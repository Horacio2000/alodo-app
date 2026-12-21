<?php

namespace Tests\Feature;

use App\Mail\LoginCodeMail;
use App\Mail\TestEmail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Les e-mails suivent le modèle commun : logo, corps, pied de page (components/mail/layout). */
class EmailDesignTest extends TestCase
{
    public function test_l_e_mail_de_connexion_suit_le_modele(): void
    {
        $html = (new LoginCodeMail('482915', 'https://alodo.test/lien', 10))->render();

        $this->assertStringContainsString('482915', $html);
        $this->assertStringContainsString('Me connecter à Alodo', $html);
        $this->assertStringContainsString('alt="alodo"', $html);
        $this->assertStringContainsString('Ne partagez jamais ce code', $html);
        $this->assertStringContainsString('© '.now()->year.' Alodo. Tous droits réservés.', $html);
        $this->assertStringContainsString('#D94535', $html, 'la couleur Alodo');
    }

    public function test_sans_lien_magique_pas_de_bouton(): void
    {
        $html = (new LoginCodeMail('482915', null, 10))->render();

        $this->assertStringNotContainsString('Me connecter à Alodo', $html);
    }

    public function test_a_l_envoi_le_logo_est_joint_au_message(): void
    {
        config(['mail.default' => 'array']);

        Mail::to('afi@example.com')->send(new TestEmail);

        $email = app('mailer')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertStringContainsString('cid:', $email->getHtmlBody(), 'logo intégré (cid:), pas un lien externe');
        $this->assertCount(1, $email->getAttachments());
        $this->assertStringContainsString('Tout fonctionne', $email->getTextBody().$email->getHtmlBody());
    }

    public function test_le_logo_existe(): void
    {
        $this->assertFileExists(public_path('images/email/logo.png'));
    }
}
