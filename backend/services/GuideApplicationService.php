<?php
declare(strict_types=1);
namespace Tour\Services;

use Tour\Core\Database;
use Tour\Core\HttpException;
use Tour\Utils\Input;

final class GuideApplicationService
{
    public function __construct(private Database $db) {}

    public static function validate(array $data): array
    {
        $years = $data['experience_years'] ?? null;
        if (!is_int($years) && !(is_string($years) && ctype_digit($years))) {
            Input::fail('experience_years', 'Enter a whole number from 0 to 80.');
        }
        if ((int) $years < 0 || (int) $years > 80) {
            Input::fail('experience_years', 'Enter a whole number from 0 to 80.');
        }
        $phone = Input::text($data['phone_number'] ?? null, 'phone_number', 40);
        if (!preg_match('/^[+0-9 () .-]{7,40}$/D', $phone) || !preg_match('/[0-9]/', $phone)) {
            Input::fail('phone_number', 'Enter a valid phone number.');
        }
        return [
            'phone_number' => $phone,
            'address' => Input::text($data['address'] ?? null, 'address', 500),
            'qualifications' => Input::text($data['qualifications'] ?? null, 'qualifications', 2000),
            'experience_years' => (int) $years,
            'languages_spoken' => Input::text($data['languages_spoken'] ?? null, 'languages_spoken', 1000),
            'professional_details' => Input::text($data['professional_details'] ?? null, 'professional_details', 10000)
        ];
    }

    public function create(int $userId, array $data): void
    {
        $values = self::validate($data);
        $this->db->execute('INSERT INTO guide_profiles
            (user_id, phone_number, address, qualifications, experience_years, languages_spoken, professional_details)
            VALUES (:user_id, :phone_number, :address, :qualifications, :experience_years, :languages_spoken, :professional_details)',
            ['user_id' => $userId] + $values);
    }

    private function find(int $id, bool $lock = false): array
    {
        $row = $this->db->fetchOne('SELECT g.*, u.full_name, u.email, u.is_active
            FROM guide_profiles g JOIN users u ON u.id = g.user_id
            WHERE g.id = :id AND u.role = \'tour_guide\'' . ($lock ? ' FOR UPDATE' : ''), ['id' => $id]);
        return $row ?? throw new HttpException(404, 'guide_not_found', 'Guide application not found.');
    }

    public function own(int $userId): array
    {
        $row = $this->db->fetchOne('SELECT id FROM guide_profiles WHERE user_id = :id', ['id' => $userId]);
        if (!$row) { throw new HttpException(404, 'guide_not_found', 'Guide application not found.'); }
        return $this->find((int) $row['id']);
    }

    public function list(array $query): array
    {
        Input::fields($query, ['status', 'limit', 'offset']);
        [$limit, $offset] = Input::pagination($query);
        $params = [];
        $where = '';
        if (isset($query['status'])) {
            $params['status'] = Input::choice($query['status'], 'status', ['pending','approved','rejected','suspended']);
            $where = ' AND g.verification_status = :status';
        }
        return $this->db->fetchAll('SELECT g.*, u.full_name, u.email, u.is_active FROM guide_profiles g
            JOIN users u ON u.id = g.user_id WHERE u.role = \'tour_guide\'' . $where .
            ' ORDER BY g.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset, $params);
    }

    public function detail(int $id): array
    {
        $row = $this->find($id);
        $row['review_history'] = $this->db->fetchAll('SELECT e.id, e.previous_status, e.new_status, e.remarks,
            e.created_at, u.full_name AS reviewer_name FROM guide_review_events e
            JOIN users u ON u.id = e.actor_user_id WHERE e.guide_id = :id ORDER BY e.id DESC', ['id' => $id]);
        return $row;
    }

    private function event(int $id, int $actor, string $from, string $to, ?string $remarks): void
    {
        $this->db->execute('INSERT INTO guide_review_events
            (guide_id, actor_user_id, previous_status, new_status, remarks) VALUES (:id, :actor, :old, :new, :remarks)',
            ['id'=>$id, 'actor'=>$actor, 'old'=>$from, 'new'=>$to, 'remarks'=>$remarks]);
    }

    public function review(int $id, int $actor, array $data): array
    {
        Input::fields($data, ['status', 'remarks']);
        $status = Input::choice($data['status'] ?? null, 'status', ['approved','rejected','suspended']);
        $remarks = isset($data['remarks']) && $data['remarks'] !== '' ?
            Input::text($data['remarks'], 'remarks', 2000) : null;
        if (in_array($status, ['rejected','suspended'], true) && $remarks === null) {
            Input::fail('remarks', 'An explanation is required for rejection or suspension.');
        }
        return $this->db->transaction(function () use ($id, $actor, $status, $remarks): array {
            $admin = $this->db->fetchOne('SELECT role, is_active FROM users WHERE id = :id FOR UPDATE', ['id'=>$actor]);
            if (!$admin || $admin['role'] !== 'admin' || !(bool) $admin['is_active']) {
                throw new HttpException(403, 'forbidden', 'Administrator access required.');
            }
            $guide = $this->find($id, true);
            $old = $guide['verification_status'];
            $allowed = ['pending'=>['approved','rejected'], 'approved'=>['suspended'], 'suspended'=>['approved']];
            if (!in_array($status, $allowed[$old] ?? [], true)) {
                throw new HttpException(409, 'invalid_transition', 'This application status change is not allowed.');
            }
            if ($status === 'approved') {
                if (!(bool) $guide['is_active']) { throw new HttpException(409, 'inactive_guide', 'The account is inactive.'); }
                self::validate($guide);
            }
            $this->db->execute('UPDATE guide_profiles SET verification_status = :status, admin_remarks = :remarks,
                reviewed_by = :actor, reviewed_at = UTC_TIMESTAMP() WHERE id = :id',
                ['status'=>$status, 'remarks'=>$remarks, 'actor'=>$actor, 'id'=>$id]);
            $this->event($id, $actor, $old, $status, $remarks);
            return $this->detail($id);
        });
    }

    public function updateOwn(int $userId, array $data): array
    {
        Input::fields($data, ['phone_number','address','qualifications','experience_years','languages_spoken','professional_details']);
        $values = self::validate($data);
        return $this->db->transaction(function () use ($userId, $values): array {
            $row = $this->db->fetchOne('SELECT id, verification_status FROM guide_profiles WHERE user_id = :id FOR UPDATE', ['id'=>$userId]);
            if (!$row) { throw new HttpException(404, 'guide_not_found', 'Guide application not found.'); }
            $old = $row['verification_status'];
            if (!in_array($old, ['pending','rejected'], true)) {
                throw new HttpException(409, 'application_locked', 'Only pending or rejected applications can be edited.');
            }
            $this->db->execute("UPDATE guide_profiles SET phone_number=:phone_number, address=:address,
                qualifications=:qualifications, experience_years=:experience_years, languages_spoken=:languages_spoken,
                professional_details=:professional_details, verification_status='pending', admin_remarks=NULL,
                reviewed_by=NULL, reviewed_at=NULL WHERE id=:id", $values + ['id'=>$row['id']]);
            if ($old === 'rejected') { $this->event((int) $row['id'], $userId, $old, 'pending', 'Applicant resubmitted.'); }
            return $this->own($userId);
        });
    }
}
