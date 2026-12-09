<?php

namespace Smindel\Silverstripe\Rag\Controller;

use Smindel\Rag\Api\AskGateway;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Injector\Injector;

class RagController extends Controller
{
    public function index(HTTPRequest $request): HTTPResponse
    {
        header('Content-Type: application/json');

        $AskGateway = Injector::inst()->get(AskGateway::class);

        $jsonRequest = json_decode($request->getBody(), true) ?: ['question' => $request->requestVar('question')];

        if ($conversation_id = $request->getSession()->get('rag_conversation_id')) $jsonRequest['conversation_id'] = $conversation_id;

        if ($jsonRequest['question']) {
            $result = $AskGateway->ask($jsonRequest);
            $request->getSession()->set('rag_conversation_id', $result['body']['conversation_id'] ?? null);
            return $this->respond($result['status'], $result['body']);
        }

        return $this->respond(404, ['error' => 'Not found.']);
    }

    public function respond(int $status, array $body): HTTPResponse
    {
        return $this->getResponse()->setStatusCode($status)->setBody(json_encode($body, JSON_PRETTY_PRINT));
    }
}
