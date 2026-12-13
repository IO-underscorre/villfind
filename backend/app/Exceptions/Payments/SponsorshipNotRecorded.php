<?php

namespace App\Exceptions\Payments;

use RuntimeException;

/**
 * The payment went through but the sponsorship could not be saved, so the
 * charge was voided (or, if even that failed, logged as critical).
 */
class SponsorshipNotRecorded extends RuntimeException {}
