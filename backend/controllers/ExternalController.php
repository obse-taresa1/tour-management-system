<?php
declare(strict_types=1);
namespace Tour\Controllers;

use Tour\Core\HttpException;
use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Integrations\ExternalGateway;

final class ExternalController
{
    public function __construct(private ExternalGateway $gateway) {}

    public function services(Request $request): Response
    {
        return Response::data($this->gateway->services());
    }

    public function history(Request $request): Response
    {
        return Response::data(['requests'=>$this->gateway->history((int) $request->attribute('user')['id'], $request->query)]);
    }

    public function operation(Request $request): Response
    {
        $operation = $request->param('operation');
        $write = $operation === 'reserve';
        if (($write && $request->method !== 'POST') || (!$write && !in_array($request->method, ['GET','HEAD'], true))) {
            throw new HttpException(405, 'method_not_allowed', 'Method not allowed.', [], ['Allow'=>$write ? 'POST' : 'GET, HEAD']);
        }
        $input = $write ? $request->json() : $request->query;
        return Response::data($this->gateway->execute($request->param('service'), $operation, $input,
            (int) $request->attribute('user')['id']), $write ? 201 : 200);
    }
}
