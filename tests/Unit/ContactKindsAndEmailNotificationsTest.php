<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\EnlivyClient;
use Enlivy\Enums\User\EmailNotifications;
use Enlivy\Enums\User\Kinds;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Organization\User;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class ContactKindsAndEmailNotificationsTest extends TestCase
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

    public function testContactsAreListedByKindAndParentWithTheParentIncluded(): void
    {
        $this->httpClient->addResponse(200, ['data' => [[
            'id' => 'org_user_2',
            'kind' => 'individual',
            'parent_organization_user_id' => 'org_user_1',
            'parent_organization_user' => ['data' => ['id' => 'org_user_1', 'object' => 'organization_user', 'kind' => 'organization']],
        ]]]);

        $contacts = $this->client->organizationUsers->list([
            'kind' => Kinds::INDIVIDUAL->value,
            'parent_organization_user_id' => 'org_user_1',
            'include' => 'parent_organization_user',
        ]);

        $contact = $contacts->data[0];
        $this->assertInstanceOf(User::class, $contact);
        $this->assertSame(Kinds::INDIVIDUAL, Kinds::from($contact->kind));
        $this->assertSame('org_user_1', $contact->parent_organization_user_id);
        $params = $this->httpClient->getLastRequest()['params'];
        $this->assertSame('individual', $params['kind']);
        $this->assertSame('org_user_1', $params['parent_organization_user_id']);
        $this->assertSame('parent_organization_user', $params['include']);
    }

    public function testEmailNotificationsAreRead(): void
    {
        $this->httpClient->addResponse(200, ['data' => array_fill_keys(EmailNotifications::values(), true)]);

        $emails = $this->client->organizationUsers->emailNotifications('org_user_1');

        $this->assertTrue($emails->weekly_recap);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('GET', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/users/org_user_1/email-notifications', $request['url']);
    }

    public function testUpdatingEmailNotificationsSendsOnlyTheOnesNamed(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['weekly_recap' => false, 'task_assigned' => true]]);

        $emails = $this->client->organizationUsers->updateEmailNotifications('org_user_1', [
            EmailNotifications::WEEKLY_RECAP->value => false,
        ]);

        $this->assertFalse($emails->weekly_recap);
        $this->assertTrue($emails->task_assigned);
        $request = $this->httpClient->getLastRequest();
        $this->assertSame('PUT', $request['method']);
        $this->assertStringEndsWith('/organizations/org_default/users/org_user_1/email-notifications', $request['url']);
        $this->assertSame(['weekly_recap' => false], $request['params']);
    }

    public function testOrganizationsIncludeTheCallersOwnContact(): void
    {
        $this->httpClient->addResponse(200, ['data' => ['id' => 'org_default', 'own_organization_user_id' => 'org_user_1']]);

        $organization = $this->client->organizations->retrieve('org_default', ['include' => 'own_organization_user_id']);

        $this->assertSame('org_user_1', $organization->own_organization_user_id);
    }

    public function testEnlivysOwnInvoicesRefuseTheIncludesNoLongerServed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->tenantBillingInvoices->list(['include' => 'bank_account']);
    }
}
