<?php

namespace Eponymos\Tests {
    use Eponymos\REST\Routes;
    use PHPUnit\Framework\TestCase;

    class CustomerNotificationEmailTest extends TestCase
    {
        public function testStageOneCustomerEmailShowsPricingSummaryWithoutAdminLink(): void
        {
            $message = $this->invokeMessage('build_stage_1_client_message', [
                [
                    'pricing_result' => [
                        'plan' => 'professional',
                        'monthly_estimate' => 862.5,
                        'annual_estimate' => 10350,
                        'active_users' => 12,
                        'active_user_days' => 180,
                    ],
                ],
            ]);

            $this->assertStringContainsString('Your Eponymos™ Pricing Estimate', $message);
            $this->assertStringContainsString('Thank you for completing the Eponymos™ Pricing Calculator.', $message);
            $this->assertStringContainsString('Based on your responses, your estimated Eponymos™ subscription is:', $message);
            $this->assertStringContainsString('Professional', $message);
            $this->assertStringContainsString('$862.50', $message);
            $this->assertStringContainsString('bill.carey@eponymos.com', $message);
            $this->assertStringContainsString('If you have any questions or would like to discuss your requirements with our sales team', $message);
            $this->assertStringContainsString('We look forward to helping you get started with Eponymos™.', $message);
            $this->assertStringContainsString('The Eponymos™ Team', $message);
            $this->assertStringNotContainsString('Team size', $message);
            $this->assertStringNotContainsString('12 people', $message);
            $this->assertStringNotContainsString('active user-days', $message);
            $this->assertStringNotContainsString('wp-admin', $message);
        }

        public function testSubmissionEmailsNeverShowMonthlyPricesBelowTheMinimum(): void
        {
            $pricing = [
                'plan' => 'casual',
                'monthly_estimate' => 50,
            ];
            $customerMessage = $this->invokeMessage('build_stage_1_client_message', [
                ['pricing_result' => $pricing],
            ]);
            $adminStageOneMessage = $this->invokeMessage('build_stage_1_admin_message', [
                451,
                'Pricing Calculator',
                $pricing,
                'person@example.test',
                '',
            ]);
            $adminStageTwoMessage = $this->invokeMessage('build_stage_2_admin_message', [
                451,
                'PR Tech Needs',
                $pricing,
                'person@example.test',
                'Example Org',
                '',
            ]);

            $this->assertStringContainsString('$150.00', $customerMessage);
            $this->assertStringContainsString('$150.00', $adminStageOneMessage);
            $this->assertStringContainsString('$150.00', $adminStageTwoMessage);
            $this->assertStringNotContainsString('$50.00', $customerMessage);
            $this->assertStringNotContainsString('$50.00', $adminStageOneMessage);
            $this->assertStringNotContainsString('$50.00', $adminStageTwoMessage);
        }

        public function testStageTwoCustomerEmailUsesRequestedCopyWithoutTableAndHasSecureReportLink(): void
        {
            $message = $this->invokeMessage('build_stage_2_client_message', [
                'https://example.test/wp-json/eponymos/v1/report/451/pdf?token=signed',
                true,
            ]);

            $this->assertStringContainsString('Your Full PR Tech Needs Report is Ready', $message);
            $this->assertStringContainsString('Thank you for completing the Eponymos™ PR Tech Needs questionnaire.', $message);
            $this->assertStringContainsString('Your personalised Full PR Tech Needs Report is attached to this email, providing an overview of your responses and recommendations based on your business requirements.', $message);
            $this->assertStringContainsString('You can also download your report securely', $message);
            $this->assertStringContainsString('color:#0000ee;text-decoration:underline;', $message);
            $this->assertStringContainsString('https://example.test/wp-json/eponymos/v1/report/451/pdf?token=signed', $message);
            $this->assertStringContainsString('bill.carey@eponymos.com', $message);
            $this->assertStringContainsString('If you have any questions about your report or would like to discuss how Eponymos™ could support your business', $message);
            $this->assertStringContainsString('We look forward to helping you get started with Eponymos™.', $message);
            $this->assertStringContainsString('The Eponymos™ Team', $message);
            $this->assertStringNotContainsString('<table', $message);
            $this->assertStringNotContainsString('Estimated Monthly Price', $message);
            $this->assertStringNotContainsString('wp-admin', $message);
        }

        public function testCustomerEmailSubjectsIncludeTheSubmissionId(): void
        {
            $this->assertSame(
                'Your Eponymos™ Pricing Estimate #233',
                $this->invokeMessage('client_notification_subject', [233, false])
            );
            $this->assertSame(
                'Your Full PR Tech Needs Report is Ready #233',
                $this->invokeMessage('client_notification_subject', [233, true])
            );
        }

        private function invokeMessage(string $methodName, array $arguments): string
        {
            $routes = new Routes();
            $method = new \ReflectionMethod(Routes::class, $methodName);
            $method->setAccessible(true);
            return html_entity_decode($method->invokeArgs($routes, $arguments), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
}

namespace Eponymos\REST {
    function esc_html($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    function esc_url($value): string
    {
        return filter_var((string) $value, FILTER_SANITIZE_URL);
    }
}