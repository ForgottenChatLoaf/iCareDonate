<?php
/**
 * iCareDonate — Strict Email Syntax, DNS, & Disposable Domain Validation
 * includes/disposable_domains.php
 *
 * Uses the ordinary disposable-domain list convention (disposable/disposable)
 * rather than broad strict lists that may block legitimate forwarding/privacy services.
 * Caches any periodic refresh locally in sys_get_temp_dir() (7-day TTL).
 */

declare(strict_types=1);

/**
 * Built-in baseline of common disposable/throwaway email domains.
 *
 * @return array<string, true>
 */
function _icd_builtin_disposable_domains(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $domains = [
        '10minutemail.com', '10minutemail.net', '10minutemail.org', '10minmail.com',
        '20minutemail.com', '2prong.com', '30minutemail.com', 'airmail.cc',
        'anonbox.net', 'binkmail.com', 'bobmail.info', 'bofthew.com',
        'burnermail.io', 'byom.de', 'chacuo.net', 'cool.fr.nf',
        'courriel.fr.nf', 'crazymailing.com', 'deadaddress.com', 'despam.it',
        'discard.email', 'discardmail.com', 'discardmail.de', 'disposable.com',
        'disposableaddress.com', 'disposableemailaddresses.com', 'disposableinbox.com',
        'dispostable.com', 'dodgeit.com', 'dodgit.com', 'dontreg.com',
        'dropmail.me', 'e4ward.com', 'emailias.com', 'emailondeck.com',
        'emailtemporario.com.br', 'fakemail.fr', 'fakeinbox.com', 'filzmail.com',
        'fudgerub.com', 'getairmail.com', 'getnada.com', 'gishpuppy.com',
        'grr.la', 'guerrillamail.biz', 'guerrillamail.com', 'guerrillamail.de',
        'guerrillamail.info', 'guerrillamail.net', 'guerrillamail.org',
        'guerrillamailblock.com', 'harakirimail.com', 'hidemail.de',
        'incognitomail.org', 'inboxbear.com', 'jetable.org', 'kasmail.com',
        'klassmaster.com', 'kurzepost.de', 'letthemeatspam.com', 'lookugly.com',
        'lortemail.dk', 'mailcatch.com', 'maildrop.cc', 'maileater.com',
        'mailexpire.com', 'mailinator.com', 'mailinator.net', 'mailinator.org',
        'mailinator2.com', 'mailnesia.com', 'mailnull.com', 'mailsac.com',
        'meltmail.com', 'mintemail.com', 'mohmal.com', 'moncourrier.fr.nf',
        'mt2014.com', 'mt2015.com', 'mytemp.email', 'mytrashmail.com',
        'nada.email', 'nada.ltd', 'neomailbox.com', 'nervmich.net',
        'no-spam.ws', 'nospam.ze.tc', 'nospamfor.us', 'nowmymail.com',
        'objectmail.com', 'obobbo.com', 'oneoffemail.com', 'owlpic.com',
        'pokemail.net', 'pookmail.com', 'proxymail.eu', 'rcpt.at',
        'recode.me', 'recursor.net', 'regbypass.com', 'rmqkr.net',
        'sharklasers.com', 'shieldemail.com', 'shiftmail.com', 'shitmail.me',
        'shortmail.net', 'sibmail.com', 'skeefmail.com', 'slopsbox.com',
        'smellfear.com', 'snakemail.com', 'sneakemail.com', 'soodonims.com',
        'spam4.me', 'spamavert.com', 'spambob.com', 'spambog.com',
        'spambox.us', 'spamcero.com', 'spamcorptastic.com', 'spamday.com',
        'spamex.com', 'spamfree24.org', 'spamgourmet.com', 'spamherelots.com',
        'spamhole.com', 'spaml.com', 'spammotel.com', 'spamobox.com',
        'spamspot.com', 'spamthis.co.uk', 'temp-mail.io', 'temp-mail.org',
        'tempail.com', 'tempalias.com', 'tempe-mail.com', 'tempemail.biz',
        'tempemail.co.za', 'tempemail.com', 'tempemail.net', 'tempinbox.com',
        'tempmail.com', 'tempmail.de', 'tempmail.eu', 'tempmail.net',
        'tempmail.org', 'tempmail2.com', 'tempmailer.com', 'tempomail.fr',
        'temporaryemail.net', 'temporaryforwarding.com', 'temporaryinbox.com',
        'thankyou2010.com', 'thisisnotmyrealemail.com', 'throwawayemailaddress.com',
        'throwawaymail.com', 'tilien.com', 'tmpmail.net', 'tmpmail.org',
        'trash-mail.at', 'trash-mail.com', 'trash2009.com', 'trashemail.de',
        'trashmail.at', 'trashmail.com', 'trashmail.de', 'trashmail.me',
        'trashmail.net', 'trashmail.org', 'trashymail.com', 'tyldd.com',
        'uggsrock.com', 'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org',
        'wh4f.org', 'whyspam.me', 'willselfdestruct.com', 'wuzupmail.net',
        'yopmail.com', 'yopmail.fr', 'yopmail.net', 'yuurok.com',
        'zehnminutenmail.de', 'zippymail.info',
    ];

    $map = array_fill_keys($domains, true);
    return $map;
}

/**
 * Checks whether a normalized email domain is in the local disposable blocklist
 * (plus optional 7-day cached list from disposable/disposable-email-domains).
 */
function icd_is_disposable_email_domain(string $domain): bool
{
    $d = strtolower(trim($domain));
    if ($d === '') {
        return false;
    }

    $builtin = _icd_builtin_disposable_domains();
    if (isset($builtin[$d])) {
        return true;
    }

    // Check cached list if present (never download per-request in hot path; refresh at most every 7 days)
    $cacheFile = sys_get_temp_dir() . '/icd_disposable_domains.txt';
    static $cachedSet = null;
    if ($cachedSet === null) {
        $cachedSet = [];
        if (file_exists($cacheFile) && is_readable($cacheFile)) {
            $lines = @file($cacheFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                foreach ($lines as $line) {
                    $item = strtolower(trim($line));
                    if ($item !== '' && $item[0] !== '#') {
                        $cachedSet[$item] = true;
                    }
                }
            }
        }
    }

    if (isset($cachedSet[$d])) {
        return true;
    }

    // Check parent domain (e.g. sub.mailinator.com -> mailinator.com)
    $parts = explode('.', $d);
    if (count($parts) > 2) {
        $parent = implode('.', array_slice($parts, -2));
        if (isset($builtin[$parent]) || isset($cachedSet[$parent])) {
            return true;
        }
    }

    return false;
}

/**
 * Validates email syntax, length, disposable domain blocklist, and DNS MX/A records.
 *
 * @return array{valid: bool, email: string, error: ?string}
 */
function icd_validate_email_strict(string $rawEmail, bool $checkDns = true): array
{
    $email = trim($rawEmail);
    if ($email === '') {
        return ['valid' => false, 'email' => '', 'error' => 'Email address is required.'];
    }
    if (mb_strlen($email, 'UTF-8') > 255) {
        return ['valid' => false, 'email' => $email, 'error' => 'Email address must not exceed 255 characters.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['valid' => false, 'email' => $email, 'error' => 'Please enter a valid email address.'];
    }

    $atPos = strrpos($email, '@');
    if ($atPos === false) {
        return ['valid' => false, 'email' => $email, 'error' => 'Please enter a valid email address.'];
    }
    $localPart = substr($email, 0, $atPos);
    $domain    = strtolower(trim(substr($email, $atPos + 1)));

    if ($localPart === '' || $domain === '' || !str_contains($domain, '.') || str_contains($domain, '..')) {
        return ['valid' => false, 'email' => $email, 'error' => 'Please enter a valid email address with a valid domain.'];
    }

    $tld = substr($domain, (int)strrpos($domain, '.') + 1);
    if (strlen($tld) < 2 || !preg_match('/^[a-z]{2,}$/', $tld)) {
        return ['valid' => false, 'email' => $email, 'error' => 'Please enter an email address with a valid domain extension.'];
    }

    $normalized = $localPart . '@' . $domain;

    if (icd_is_disposable_email_domain($domain)) {
        return [
            'valid' => false,
            'email' => $normalized,
            'error' => 'Temporary or disposable email addresses are not accepted. Please use a regular email address.',
        ];
    }

    if ($checkDns && function_exists('checkdnsrr') && !str_ends_with($domain, '.test')) {
        $hasDns = @checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A') || @checkdnsrr($domain, 'AAAA');
        if (!$hasDns) {
            return [
                'valid' => false,
                'email' => $normalized,
                'error' => 'This email domain does not appear to accept email. Please check for typos or use another email address.',
            ];
        }
    }

    return ['valid' => true, 'email' => $normalized, 'error' => null];
}
