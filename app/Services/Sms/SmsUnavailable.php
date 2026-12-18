<?php

namespace App\Services\Sms;

use RuntimeException;

/** Le SMS est refusé : pas de quota, plafond du mois atteint… Le message s'affiche tel quel. */
class SmsUnavailable extends RuntimeException {}
