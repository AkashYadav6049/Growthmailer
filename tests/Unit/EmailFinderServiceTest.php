<?php

namespace Tests\Unit;

use App\Services\EmailFinderService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EmailFinderServiceTest extends TestCase
{
    public function test_email_classification_matches_role_prefixes(): void
    {
        $service = new EmailFinderService();

        $this->assertSame('HR/Career', $service->classifyEmail('hr@example.com'));
        $this->assertSame('Sales/Marketing', $service->classifyEmail('sales@example.com'));
        $this->assertSame('Support', $service->classifyEmail('support@example.com'));
        $this->assertSame('Person/Other', $service->classifyEmail('john.doe@example.com'));
        $this->assertSame('Other', $service->classifyEmail('person@example.com'));
    }

    public function test_email_extraction_removes_duplicates_case_insensitively(): void
    {
        $service = new EmailFinderService();

        $emails = $service->extractEmails('Contact INFO@Example.com or info@example.com and sales@example.com.');

        $this->assertSame(['info@example.com', 'sales@example.com'], $emails);
    }

    public function test_phone_extraction_supports_common_formats(): void
    {
        $service = new EmailFinderService();

        $phones = $service->extractPhones('Call us +91 120 459 4900, +91 9876543210, 0120-459-4900, +1 (555) 123-4567, +971 50 649 6230, +91 9509624545 and +91 95096 24545');

        $this->assertContains('+91 120 459 4900', $phones);
        $this->assertContains('+91 9876543210', $phones);
        $this->assertContains('0120-459-4900', $phones);
        $this->assertContains('+1 (555) 123-4567', $phones);
        $this->assertContains('+971 50 649 6230', $phones);
        $this->assertCount(1, array_filter($phones, fn ($phone) => preg_replace('/\D+/', '', $phone) === '919509624545' || preg_replace('/\D+/', '', $phone) === '9509624545'));
    }

    public function test_email_extraction_decodes_obfuscated_public_emails(): void
    {
        $service = new EmailFinderService();

        $emails = $service->extractEmails(implode(' ', [
            'Email: marketing @ samplecorp.com',
            'john.doe [at] samplecorp.com',
            'support [at] example [dot] com',
            'name (at) domain (dot) com',
            'sales-info@example.co.in',
            'support[at]example.com',
            'support {at} helpdesk {dot} co {dot} in',
            'person at company dot org',
        ]));

        $this->assertContains('marketing@samplecorp.com', $emails);
        $this->assertContains('john.doe@samplecorp.com', $emails);
        $this->assertContains('support@example.com', $emails);
        $this->assertContains('name@domain.com', $emails);
        $this->assertContains('sales-info@example.co.in', $emails);
        $this->assertContains('support@helpdesk.co.in', $emails);
        $this->assertContains('person@company.org', $emails);
    }

    public function test_official_domain_detection_matches_subdomains(): void
    {
        $service = new EmailFinderService();

        $this->assertTrue($service->isOfficialDomainEmail('support@samplecorp.com', 'samplecorp.com'));
        $this->assertTrue($service->isOfficialDomainEmail('support@mail.samplecorp.com', 'samplecorp.com'));
        $this->assertFalse($service->isOfficialDomainEmail('support@gmail.com', 'samplecorp.com'));
    }

    public function test_url_validation_blocks_localhost(): void
    {
        $service = new EmailFinderService();

        $this->expectException(InvalidArgumentException::class);

        $service->validatePublicUrl('http://127.0.0.1/test');
    }
}
