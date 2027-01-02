<?php
declare(strict_types=1);

namespace Tour\Services;

use PDOException;
use Tour\Core\Database;
use Tour\Core\HttpException;
use Tour\Models\User;
use Tour\Utils\Validator;

final class AuthService
{
    public function __construct(private Database $database, private User $users) {}

    private function fields(array $data, array $allowed): void
    {
        $unknown = array_diff(array_keys($data), $allowed);
        if ($unknown !== []) {
            throw new HttpException(422, 'validation_failed', 'Unexpected fields were supplied.');
        }
    }

    private function identity(array $data): array
    {
        foreach (['full_name', 'email'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }
        $valid = Validator::validate($data, [
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254'],
        ]);
        return [$valid['full_name'], strtolower($valid['email'])];
    }

    private function password(mixed $password): string
    {
        // PASSWORD_DEFAULT uses bcrypt on PHP 8.3 and accepts at most 72 bytes.
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new HttpException(422, 'validation_failed', 'Password must be 12-72 bytes and contain no null bytes.');
        }
        return $password;
    }

    private function details(mixed $details): string
    {
        $valid = Validator::validate(['professional_details' => $details], [
            'professional_details' => ['required', 'string', 'max:10000'],
        ]);
        return trim($valid['professional_details']);
    }

    private function duplicateEmail(PDOException $error): never
    {
        if (($error->errorInfo[1] ?? null) === 1062) {
            throw new HttpException(409, 'email_in_use', 'An account with that email already exists.');
        }
        throw $error;
    }

    public function register(array $data): array
    {
        $guideFields = ['phone_number','address','qualifications','experience_years','languages_spoken','professional_details'];
        $this->fields($data, array_merge(['full_name', 'email', 'password', 'password_confirmation', 'role'], $guideFields));
        [$name, $email] = $this->identity($data);
        $password = $this->password($data['password'] ?? null);
        if (!is_string($data['password_confirmation'] ?? null) || $password !== $data['password_confirmation']) {
            throw new HttpException(422, 'password_mismatch', 'Password confirmation does not match.');
        }
        $role = $data['role'] ?? 'customer';
        if (!in_array($role, ['customer', 'tour_guide'], true)) {
            throw new HttpException(422, 'invalid_role', 'Registration is available for customers and tour guides.');
        }
        if ($role === 'tour_guide') { GuideApplicationService::validate($data); }
        if ($role === 'customer' && array_intersect(array_keys($data), $guideFields) !== []) {
            throw new HttpException(422, 'validation_failed', 'Guide application fields are for tour guides.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            return $this->database->transaction(function () use ($name, $email, $hash, $role, $data): array {
                $id = $this->users->create($name, $email, $hash, $role);
                if ($role === 'tour_guide') {
                    (new GuideApplicationService($this->database))->create($id, $data);
                }
                return User::publicData($this->users->findById($id));
            });
        } catch (PDOException $error) {
            $this->duplicateEmail($error);
        }
    }

    public function authenticate(array $data): array
    {
        $this->fields($data, ['email', 'password']);
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($email) || !is_string($password) || strlen($email) > 254 || strlen($password) > 72
            || str_contains($password, "\0")) {
            throw new HttpException(401, 'invalid_credentials', 'Invalid email or password.');
        }
        $user = $this->users->findCredentials(strtolower(trim($email)));
        // A fixed valid bcrypt hash keeps missing-account requests on the verification path.
        $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $verified = password_verify($password, $user['password_hash'] ?? $dummy);
        if (!$verified || $user === null || !(bool) $user['is_active']) {
            throw new HttpException(401, 'invalid_credentials', 'Invalid email or password.');
        }
        return ['user' => User::publicData($user), 'auth_version' => hash('sha256', $user['password_hash'])];
    }

    public function updateProfile(int $id, array $data): array
    {
        $this->fields($data, ['full_name', 'email']);
        [$name, $email] = $this->identity($data);
        try {
            return $this->database->transaction(function () use ($id, $name, $email): array {
                $user = $this->requireUser($id);
                if (!(bool) $user['is_active']) {
                    throw new HttpException(401, 'unauthenticated', 'Authentication required.');
                }
                $this->users->updateProfile($id, $name, $email);
                return User::publicData($this->users->findById($id));
            });
        } catch (PDOException $error) {
            $this->duplicateEmail($error);
        }
    }

    public function changePassword(int $id, array $data): string
    {
        $this->fields($data, ['current_password', 'new_password']);
        $password = $this->password($data['new_password'] ?? null);
        $current = $data['current_password'] ?? null;
        if (!is_string($current) || strlen($current) > 72 || str_contains($current, "\0")) {
            throw new HttpException(422, 'validation_failed', 'A valid current password is required.');
        }
        return $this->database->transaction(function () use ($id, $password, $current): string {
            $this->requireUser($id);
            $row = $this->database->fetchOne('SELECT password_hash, is_active FROM users WHERE id = :id', ['id' => $id]);
            if (!$row || !(bool) $row['is_active'] || !password_verify($current, $row['password_hash'])) {
                throw new HttpException(403, 'invalid_credentials', 'Current password is incorrect.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $this->users->updatePassword($id, $hash);
            return hash('sha256', $hash);
        });
    }

    public function createFirstAdmin(array $data): void
    {
        [$name, $email] = $this->identity($data);
        $hash = password_hash($this->password($data['password'] ?? null), PASSWORD_DEFAULT);
        $lock = $this->database->fetchOne("SELECT GET_LOCK('tour_management_initial_admin', 10) AS acquired");
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            throw new \RuntimeException('Could not acquire the administrator setup lock.');
        }
        try {
            $this->database->transaction(function () use ($name, $email, $hash): void {
                if ($this->database->fetchOne("SELECT id FROM users WHERE role = 'admin' LIMIT 1 FOR UPDATE") !== null) {
                    throw new HttpException(409, 'admin_exists', 'An administrator already exists.');
                }
                $this->users->create($name, $email, $hash, 'admin');
            });
        } catch (PDOException $error) {
            $this->duplicateEmail($error);
        } finally {
            $this->database->fetchOne("SELECT RELEASE_LOCK('tour_management_initial_admin') AS released");
        }
    }

    private function requireUser(int $id): array
    {
        return $this->users->findById($id, true)
            ?? throw new HttpException(404, 'user_not_found', 'User not found.');
    }

    public function changeRole(int $actor, int $id, array $data): array
    {
        $this->fields($data, ['role', 'professional_details']);
        $role = $data['role'] ?? null;
        if (!in_array($role, ['admin', 'manager', 'tour_guide', 'customer'], true)) {
            throw new HttpException(422, 'invalid_role', 'Invalid role.');
        }
        if ($actor === $id) {
            throw new HttpException(403, 'self_management_forbidden', 'Administrators cannot change their own role.');
        }
        return $this->database->transaction(function () use ($actor, $id, $role, $data): array {
            $admins = $this->users->lockActiveAdmins();
            if (!in_array($actor, array_map(static fn ($row) => (int) $row['id'], $admins), true)) {
                throw new HttpException(403, 'forbidden', 'Administrator access required.');
            }
            $user = $this->requireUser($id);
            if ($this->users->hasGuideProfile($id) && array_key_exists('professional_details', $data)) {
                throw new HttpException(409, 'guide_profile_exists', 'Existing guide applications cannot be edited through role management.');
            }
            if ($role !== 'tour_guide' && $this->users->hasGuideProfile($id)) {
                throw new HttpException(409, 'guide_profile_exists', 'A guide with a profile cannot be assigned another role.');
            }
            if (array_key_exists('professional_details', $data) && $role !== 'tour_guide') {
                throw new HttpException(422, 'validation_failed', 'Professional details are for tour guides.');
            }
            $details = $role === 'tour_guide' && array_key_exists('professional_details', $data)
                ? $this->details($data['professional_details']) : null;
            if ($role === 'tour_guide' && !$this->users->hasGuideProfile($id) && $details === null) {
                throw new HttpException(422, 'validation_failed', 'Professional details are required for a tour guide.');
            }
            $this->users->setRole($id, $role);
            if ($details !== null && !$this->users->hasGuideProfile($id)) {
                $this->users->saveGuideDetails($id, $details);
            }
            return User::publicData($this->users->findById($id));
        });
    }

    public function changeActive(int $actor, int $id, array $data): array
    {
        $this->fields($data, ['is_active']);
        if (!isset($data['is_active']) || !is_bool($data['is_active'])) {
            throw new HttpException(422, 'validation_failed', 'is_active must be a boolean.');
        }
        if ($actor === $id) {
            throw new HttpException(403, 'self_management_forbidden', 'Administrators cannot change their own active status.');
        }
        return $this->database->transaction(function () use ($actor, $id, $data): array {
            $admins = $this->users->lockActiveAdmins();
            if (!in_array($actor, array_map(static fn ($row) => (int) $row['id'], $admins), true)) {
                throw new HttpException(403, 'forbidden', 'Administrator access required.');
            }
            $this->requireUser($id);
            $this->users->setActive($id, $data['is_active']);
            return User::publicData($this->users->findById($id));
        });
    }
}
