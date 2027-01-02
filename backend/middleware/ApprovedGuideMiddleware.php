<?php
declare(strict_types=1);
namespace Tour\Middleware;

use Tour\Core\Database;
use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;

final class ApprovedGuideMiddleware
{
    public function __construct(private Database $db) {}

    public function __invoke(Request $request, callable $next): Response
    {
        $user = $request->attribute('user');
        if ($user['role'] === 'tour_guide') {
            $row = $this->db->fetchOne('SELECT verification_status FROM guide_profiles WHERE user_id = :id', ['id'=>$user['id']]);
            if (!$row || $row['verification_status'] !== 'approved') {
                throw new HttpException(403, 'guide_not_approved', 'Guide approval is required for this operation.');
            }
        }
        return $next($request);
    }
}
