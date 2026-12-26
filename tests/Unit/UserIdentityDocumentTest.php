<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\EnlivyPortalClient;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Organization\UserIdentityDocument;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class UserIdentityDocumentTest extends TestCase
{
    private MockHttpClient $httpClient;
    private EnlivyClient $client;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
        $this->client = new EnlivyClient([
            'api_key' => '1|test_token',
            'organization_id' => 'org_default',
            'http_client' => $this->httpClient,
        ]);
    }

    public function testListTypesEachDocumentAndSendsItsFilters(): void
    {
        $this->httpClient->addResponse(200, ['data' => [
            ['id' => 'org_useridoc_1', 'kind' => 'passport', 'is_current' => true],
        ]]);

        $documents = $this->client->userIdentityDocuments->list('org_user_1', [
            'kind' => 'passport',
            'country_code' => 'RO',
            'is_current' => true,
            'include' => ['organization_user'],
        ]);

        $this->assertInstanceOf(UserIdentityDocument::class, $documents->data[0]);
        $this->assertTrue($documents->data[0]->is_current);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertStringContainsString('/organizations/org_default/users/org_user_1/identity-documents', $request['url']);
    }

    public function testListRefusesAFilterTheRouteDoesNotTake(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->userIdentityDocuments->list('org_user_1', ['status' => 'active']);
    }

    public function testCreateRetrieveAndUpdateAnswerTheDocument(): void
    {
        $this->httpClient->addResponse(201, ['data' => ['id' => 'org_useridoc_1', 'kind' => 'identity_card']]);
        $created = $this->client->userIdentityDocuments->create('org_user_1', [
            'kind' => 'identity_card',
            'country_code' => 'RO',
            'information' => ['nid_serial' => 'XX', 'nid_number' => '000000'],
            'issued_on' => '2020-01-01',
            'expiration_date' => '2030-01-01',
        ]);
        $this->assertInstanceOf(UserIdentityDocument::class, $created);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/users/org_user_1/identity-documents', $request['url']);
        $this->assertSame('identity_card', $request['params']['kind']);

        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_useridoc_1']]);
        $this->assertInstanceOf(
            UserIdentityDocument::class,
            $this->client->userIdentityDocuments->retrieve('org_user_1', 'org_useridoc_1', ['include' => 'organization_user']),
        );
        $this->assertStringEndsWith('/users/org_user_1/identity-documents/org_useridoc_1', $this->httpClient->getLastRequest()['url']);

        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_useridoc_1', 'expiration_date' => '2031-01-01']]);
        $updated = $this->client->userIdentityDocuments->update('org_user_1', 'org_useridoc_1', ['expiration_date' => '2031-01-01']);
        $this->assertInstanceOf(UserIdentityDocument::class, $updated);
        $this->assertSame('PUT', $this->httpClient->getLastRequest()['method']);
    }

    public function testDeleteAndRestoreAnswerStatus(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['status' => 'ok']]);
        $deleted = $this->client->userIdentityDocuments->delete('org_user_1', 'org_useridoc_1');
        $this->assertNotInstanceOf(UserIdentityDocument::class, $deleted);
        $this->assertSame('DELETE', $this->httpClient->getLastRequest()['method']);
        $this->assertStringEndsWith('/users/org_user_1/identity-documents/org_useridoc_1', $this->httpClient->getLastRequest()['url']);

        $this->httpClient->addResponse(200, ['data' => ['status' => 'ok']]);
        $this->assertSame('ok', $this->client->userIdentityDocuments->restore('org_user_1', 'org_useridoc_1')->status);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertStringEndsWith('/users/org_user_1/identity-documents/restore/org_useridoc_1', $request['url']);
    }

    public function testRefusesAnIncludeTheDocumentDoesNotHave(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->userIdentityDocuments->retrieve('org_user_1', 'org_useridoc_1', ['include' => 'organization']);
    }

    public function testAContactTakesTheIncludeOfItsCurrentDocuments(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_user_1', 'identity_documents' => ['data' => []]]]);

        $this->client->organizationUsers->retrieve('org_user_1', ['include' => ['identity_documents']]);

        $this->assertSame(1, $this->httpClient->getRequestCount());
    }

    public function testAPortalCustomerListsAndAddsTheirOwnDocuments(): void
    {
        $portal = new EnlivyPortalClient([
            'portal_token' => 'portal_tok',
            'organization_id' => 'org_default',
            'http_client' => $this->httpClient,
        ]);

        $this->httpClient->addResponse(200, ['data' => [['id' => 'org_useridoc_1', 'kind' => 'national_identifier']]]);
        $documents = $portal->profile->identityDocuments(['is_current' => true]);
        $this->assertInstanceOf(UserIdentityDocument::class, $documents->data[0]);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/profile/identity-documents', $request['url']);

        $this->httpClient->addResponse(201, ['data' => ['id' => 'org_useridoc_2', 'kind' => 'passport']]);
        $created = $portal->profile->createIdentityDocument([
            'kind' => 'passport',
            'country_code' => 'RO',
            'information' => ['passport_number' => '000000000'],
        ]);
        $this->assertInstanceOf(UserIdentityDocument::class, $created);
        $this->assertSame('POST', $this->httpClient->getLastRequest()['method']);
    }
}
