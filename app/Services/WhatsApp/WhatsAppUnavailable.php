<?php

namespace App\Services\WhatsApp;

use RuntimeException;

/** WhatsApp n'a pas accepté le message (clé invalide, numéro sans WhatsApp, panne de Meta…). */
class WhatsAppUnavailable extends RuntimeException {}
