<?php

namespace Tests\Feature\Auth;

use App\Models\OtpCode;
use App\Services\Auth\OtpResult;
use App\Services\Auth\OtpService;
use App\Services\Auth\TooManyCodeRequests;
use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeWhatsAppSender;
use Tests\TestCase;

/** Codes de connexion reçus : 10 minutes, 5 essais, stockés hachés, usage unique (NF-12). */
class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+2290197000000';

    private FakeWhatsAppSender $whatsapp;

    private OtpService $otp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsapp = new FakeWhatsAppSender;
        $this->app->instance(WhatsAppSender::class, $this->whatsapp);
        $this->otp = $this->app->make(OtpService::class);
    }

    public function test_le_code_est_envoye_par_whatsapp_et_stocke_hache(): void
    {
        $code = $this->otp->send(self::PHONE);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertSame(self::PHONE, $this->whatsapp->sent[0]['phone']);
        $this->assertSame($code, $this->whatsapp->sent[0]['code']);
        $this->assertNotSame($code, OtpCode::first()->code_hash, 'le code ne doit jamais être stocké en clair');
    }

    public function test_bon_code_valide_une_seule_fois(): void
    {
        $code = $this->otp->send(self::PHONE);

        $this->assertSame(OtpResult::Valid, $this->otp->verify(self::PHONE, $code));
        $this->assertSame(OtpResult::Expired, $this->otp->verify(self::PHONE, $code), 'usage unique');
    }

    public function test_code_expire_apres_10_minutes(): void
    {
        $code = $this->otp->send(self::PHONE);

        $this->travel(11)->minutes();

        $this->assertSame(OtpResult::Expired, $this->otp->verify(self::PHONE, $code));
    }

    public function test_cinq_essais_maximum(): void
    {
        $code = $this->otp->send(self::PHONE);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 1; $i <= 4; $i++) {
            $this->assertSame(OtpResult::Invalid, $this->otp->verify(self::PHONE, $wrong));
        }
        $this->assertSame(OtpResult::TooManyAttempts, $this->otp->verify(self::PHONE, $wrong));

        // Même le bon code ne passe plus : il faut en demander un nouveau.
        $this->assertSame(OtpResult::TooManyAttempts, $this->otp->verify(self::PHONE, $code));
    }

    public function test_un_nouveau_code_annule_le_precedent(): void
    {
        $first = $this->otp->send(self::PHONE);
        $second = $this->otp->send(self::PHONE);

        if ($first !== $second) {
            $this->assertSame(OtpResult::Invalid, $this->otp->verify(self::PHONE, $first));
        }
        $this->assertSame(OtpResult::Valid, $this->otp->verify(self::PHONE, $second));
    }

    public function test_trois_envois_maximum_en_10_minutes(): void
    {
        $this->otp->send(self::PHONE);
        $this->otp->send(self::PHONE);
        $this->otp->send(self::PHONE);

        $this->expectException(TooManyCodeRequests::class);
        $this->otp->send(self::PHONE);
    }
}
