<?php

namespace Tests\Feature;

use App\Services\AiTemplateService;
use ReflectionMethod;
// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_ai_template_parser_rejects_incomplete_json(): void
    {
        $parser = new ReflectionMethod(AiTemplateService::class, 'parseJsonText');
        $parser->setAccessible(true);

        $this->expectExceptionMessage('AI response was invalid, incomplete, or missing subject/body.');

        $parser->invoke(new AiTemplateService(), '{ "subject": "Enhancing Your Restaurant Digital Presence"');
    }

    public function test_ai_template_parser_returns_complete_subject_and_body(): void
    {
        $parser = new ReflectionMethod(AiTemplateService::class, 'parseJsonText');
        $parser->setAccessible(true);

        $result = $parser->invoke(new AiTemplateService(), json_encode([
            'subject' => 'Grow Restaurant Bookings',
            'body' => "Dear Owner,\n\nThis is a complete email body.\n\nBest regards,\nAkash",
        ]));

        $this->assertSame('Grow Restaurant Bookings', $result['subject']);
        $this->assertStringContainsString('complete email body', $result['body']);
    }
}
