<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** La commande alodo:test-email vérifie la configuration e-mail. */
class TestEmailCommandTest extends TestCase
{
    public function test_envoie_un_message_de_test(): void
    {
        config(['mail.default' => 'array']);

        $this->artisan('alodo:test-email', ['adresse' => 'afi@example.com'])
            ->expectsOutputToContain('Message envoyé à afi@example.com')
            ->assertExitCode(0);

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('afi@example.com', $sent->first()->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_refuse_une_adresse_invalide(): void
    {
        Mail::fake();

        $this->artisan('alodo:test-email', ['adresse' => 'pas-une-adresse'])->assertExitCode(1);
        Mail::assertNothingOutgoing();
    }
}
