<?php
declare(strict_types=1);

namespace Tour\Controllers;

use Tour\Core\Request;
use Tour\Core\Response;
use Tour\Services\CatalogService;
use Tour\Utils\Input;

abstract class ResourceController
{
    protected const KIND = '';

    public function __construct(protected CatalogService $catalog) {}

    public function index(Request $request): Response
    {
        return Response::data([$this::KIND => $this->catalog->list($this::KIND, $request->query)]);
    }

    public function show(Request $request): Response
    {
        return Response::data(['record' => $this->catalog->get($this::KIND, Input::integer($request->param('id'), 'id'))]);
    }

    public function manageIndex(Request $request): Response
    {
        return Response::data([$this::KIND => $this->catalog->list($this::KIND, $request->query, null, true)]);
    }

    public function manageShow(Request $request): Response
    {
        return Response::data(['record' => $this->catalog->get($this::KIND, Input::integer($request->param('id'), 'id'), true)]);
    }

    public function create(Request $request): Response
    {
        $record = $this->catalog->save($this::KIND, null, $request->json(), $request->attribute('user'));
        return Response::data(['record' => $record], 201, ['Location' => $this::KIND . '/' . $record['id']]);
    }

    public function update(Request $request): Response
    {
        return Response::data(['record' => $this->catalog->save(
            $this::KIND, Input::integer($request->param('id'), 'id'), $request->json(), $request->attribute('user'), $request->method === 'PUT'
        )]);
    }

    public function delete(Request $request): Response
    {
        $this->catalog->delete($this::KIND, Input::integer($request->param('id'), 'id'), $request->attribute('user'));
        return Response::data(['message' => 'Record deleted.']);
    }
}
