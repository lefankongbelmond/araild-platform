<?php

namespace App\Payments\CamPay;

/** Erreur CamPay ou refus métier : message affichable tel quel (jamais de secret). */
class CamPayException extends \RuntimeException {}
