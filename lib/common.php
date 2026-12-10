<?php

/* Prevents the poor mail server from suffering if it receives a message with many references */
/* (References: <xxx> or In-Reply-To: <xxx>) */
define('REFERENCES_LIMIT', 20);

function error($str)
{
    head("PHP news : error");
    echo "<section class=\"content\"><blockquote><strong>Error:</strong> ",
       clean(to_utf8($str)), "</blockquote></section>\n";
    foot();
    die();
}

/* Borrowed from web-php repo. */
function clean($var): string
{
    return htmlspecialchars((string) $var, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

// Try to check that this email address is valid
function is_emailable_address($email)
{
    $email = filter_var($email, FILTER_VALIDATE_EMAIL);
    // No email, no validation
    if (!$email) {
        return false;
    }

    $host = substr($email, strrpos($email, '@') + 1);
    // addresses from our mailing-list servers
    $host_regex = "!(lists\.php\.net|chek[^.*]\.com)!i";
    if (preg_match($host_regex, $host)) {
        return false;
    }

    return true;
}

// Returns the real IP address of the user
function i2c_realip()
{
    // No IP found (will be overwritten by for
    // if any IP is found behind a firewall)
    $ip = false;

    // If HTTP_CLIENT_IP is set, then give it priority
    if (!empty($_SERVER["HTTP_CLIENT_IP"])) {
        $ip = $_SERVER["HTTP_CLIENT_IP"];
    }

    // User is behind a proxy and check that we discard RFC1918 IP addresses
    // if they are behind a proxy then only figure out which IP belongs to the
    // user.  Might not need any more hackin if there is a squid reverse proxy
    // infront of apache.
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // Put the IP's into an array which we shall work with shortly.
        $ips = explode(", ", $_SERVER['HTTP_X_FORWARDED_FOR']);
        if ($ip) {
            array_unshift($ips, $ip);
            $ip = false;
        }

        for ($i = 0; $i < count($ips); $i++) {
            // Skip RFC 1918 IP's 10.0.0.0/8, 172.16.0.0/12 and
            // 192.168.0.0/16
            // Also skip RFC 6598 IP's
            $regex = '/^(?:10|100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])|172\.(?:1[6-9]|2\d|3[01])|192\.168)\./';
            if (!preg_match($regex, $ips[$i]) && ip2long($ips[$i])) {
                $ip = $ips[$i];
                break;
            }
        }
    }

    // Return with the found IP or the remote address
    return $ip ?: $_SERVER['REMOTE_ADDR'];
}

/*
 This code is used to post data to the central server which
 can store the data in database and/or mail notices or requests
 to PHP.net stuff and servers
*/
function posttohost($url, $data)
{
    $data = http_build_query($data);

    $opts = [
        'method' => 'POST',
        'header' => 'Content-type: application/x-www-form-urlencoded',
        'content' => $data,
    ];
    $sslOpts = [
        'allow_self_signed' => true, // this connects internally
        'verify_peer_name' => false, // our self-signed cert is for 'php.net'
    ];

    $ctx = stream_context_create(['http' => $opts, 'ssl' => $sslOpts]);

    return file_get_contents($url, false, $ctx);
}

function cacheHeader(int $cacheTimeSeconds = 180)
{
    header("Cache-Control: public, max-age={$cacheTimeSeconds}");
}

function head($unescapedTitle = "PHP Mailing Lists (PHP News)", int $cacheTimeSeconds = 180)
{
    header("Content-type: text/html; charset=utf-8");
    cacheHeader($cacheTimeSeconds);

    ?>
<!doctype html>
<html lang="en">
 <head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo clean($unescapedTitle); ?></title>
  <link href="//fonts.googleapis.com/css?family=Fira+Sans|Source+Sans+Pro:300,400,600,400italic,600italic|Source+Code+Pro&amp;subset=latin,latin-ext" rel="stylesheet">
  <link rel="stylesheet" href="/style.css" type="text/css" />
  <link rel="shortcut icon" href="//www.php.net/favicon.ico">
 </head>
 <body>
  <header class="header">
   <nav class="header-inner">
    <a href="/" class="header-brand">
      <img src="//www.php.net/images/logos/php-logo.svg" class="header-brand-img" alt="PHP" height="24" width="48">
      <span class="header-brand-text">lists</span>
    </a>
    <ul class="header-menu">
      <li class="header-menu-item">
        <a class="header-menu-item-link" href="https://www.php.net/downloads.php">Downloads</a>
      </li>
      <li class="header-menu-item">
        <a class="header-menu-item-link" href="https://www.php.net/docs.php">Documentation</a>
      </li>
      <li class="header-menu-item">
        <a class="header-menu-item-link" href="https://www.php.net/get-involved.php">Get Involved</a>
      </li>
      <li class="header-menu-item mod-active">
        <a class="header-menu-item-link" href="https://www.php.net/support.php">Help</a>
      </li>
     </ul>
     <form class="search-form" action="https://www.php.net/search.php">
      <input class="search-input" value="" name="pattern" placeholder="Search">
     </form>
    <div class="menu-icon" onclick="document.querySelector('.menu-mobile').classList.toggle('hide')">☰ MENU</div>
     <ul class="menu-mobile hide">
      <li class="menu-mobile-item">
        <a class="menu-mobile-item-link" href="https://www.php.net/downloads.php">Downloads</a>
      </li>
      <li class="menu-mobile-item">
        <a class="menu-mobile-item-link" href="https://www.php.net/docs.php">Documentation</a>
      </li>
      <li class="menu-mobile-item">
        <a class="menu-mobile-item-link" href="https://www.php.net/get-involved.php">Get Involved</a>
      </li>
      <li class="menu-mobile-item mod-active">
        <a class="menu-mobile-item-link" href="https://www.php.net/support.php">Help</a>
      </li>
     </ul>
   </nav>
  </header>
    <?php
}

function foot()
{
    ?>

 <footer class="footer">
    <ul class="footer-nav">
     <li class="footer-nav-item">
       <a class="footer-nav-item-link" href="https://www.php.net/copyright.php">
         Copyright ©2001-<?php echo date('Y'); ?> The PHP Group
       </a>
     </li>
     <li class="footer-nav-item">
       <a class="footer-nav-item-link" href="https://www.php.net/my.php">My PHP.net</a>
     </li>
     <li class="footer-nav-item">
       <a class="footer-nav-item-link" href="https://www.php.net/contact.php">Contact</a>
     </li>
     <li class="footer-nav-item">
       <a class="footer-nav-item-link" href="https://www.php.net/sites.php">Other PHP.net sites</a>
     </li>
     <li class="footer-nav-item">
       <a class="footer-nav-item-link" href="https://www.php.net/privacy.php">Privacy policy</a>
     </li>
    </ul>
 </footer>
 </body>
</html>
    <?php
}

function to_utf8($str, $charset = 'iso-8859-1')
{
    $n = iconv($charset, 'utf-8', $str);
    if ($n === false) {
        return $str;
    }
    return $n;
}

function decode_header($charset, $encoding, $text)
{
    if (strtolower($encoding) == "b") {
        $text = base64_decode($text);
    } else {
        $text = quoted_printable_decode(str_replace('_', ' ', $text));
    }
    return to_utf8($text, $charset);
}

function recode_header($header, $basecharset)
{
    if (strpos($header, "=?") === false) {
        return to_utf8($header, $basecharset);
    }

    // MIME decoders must ignore whitespace between adjacent encoded words.
    $encodedWord = '=\?[^?\s]+\?[bq]\?[^?\s]+\?=';
    $header = preg_replace('/(' . $encodedWord . ')[ \t\r\n]+(?=' . $encodedWord . ')/i', '$1', $header) ?? $header;

    return preg_replace_callback(
        "/=\\?(.+?)\\?([qb])\\?(.+?)(\\?=|$)/i",
        function ($m) {
            return decode_header($m[1], $m[2], $m[3]);
        },
        $header
    );
}

/* Email spam protection (taken from php-bugs-web) */
function spam_protect($txt)
{
    $translate = array('@' => ' at ', '.' => ' dot ');

    /* php.net addresses are not protected! */
    if (preg_match('/^(.+)@php\.net/i', $txt)) {
        return $txt;
    } else {
        return strtr($txt, $translate);
    }
}


# this turns some common forms of email addresses into mailto: links
function format_author($a, $charset = 'iso-8859-1', $nameOnly = false)
{
    $a = recode_header($a, $charset);
    if (preg_match("/^\s*(.+)\s+\\(\"?(.+?)\"?\\)\s*$/", $a, $ar)) {
        $email= spam_protect($ar[1]);
        $name = $ar[2];
    }

    // Treat the address as one angle-bracketed part, so extra
    // brackets in the display name do not confuse parsing.

    elseif (preg_match("/^\s*\"?(.+?)\"?\s*<([^<>]+)>\s*$/", $a, $ar)) {
        $email = spam_protect($ar[2]);
        $name = $ar[1];
    }
    elseif (strpos($a, "@") !== false) {
       $email = $name = spam_protect($a);
    } else {
        $email = $name = $a;
    }

    $name = clean($name);

    if ($nameOnly) {
        return str_replace(" ", "&nbsp;", $name);
    } else {
        return "<a href=\"mailto:" .
            clean(urlencode($email)) .
            "\" class=\"email fn n\">" .
            str_replace(" ", "&nbsp;", $name) . "</a>";
    }
}

function format_subject($s, $charset = 'iso-8859-1')
{
    global $article;
    $s = subject_for_display(recode_header($s, $charset) ?? $s);

    // make this look better on the preview page..
    if (strlen($s) > 150 && !isset($article)) {
        $s = substr($s, 0, 150) . "...";
    } else {
        $s = wordwrap($s, 150);
    }
    return nl2br(clean($s));
}

function subject_for_display($subject): string
{
    preg_match('/^Re:\s*/i', $subject, $matches);
    $leadingReply = $matches[0] ?? '';
    $subject = substr($subject, strlen($leadingReply));
    $replyAfterTag = '';

    while (($withoutTags = strip_subject_list_tags($subject)) !== $subject) {
        $subject = $withoutTags;
        if (preg_match('/^Re:\s*/i', $subject, $matches)) {
            $replyAfterTag = $matches[0];
            $subject = substr($subject, strlen($replyAfterTag));
        }
    }

    return $leadingReply . $replyAfterTag . $subject;
}

function subject_for_comparison($subject, $charset): string
{
    $subject = recode_header($subject, $charset) ?? $subject;

    // Reply prefixes and list tags can be interleaved.
    do {
        $previous = $subject;
        $subject = preg_replace('/^\s*(?:(?:re|fw|fwd|aw|sv)\s*:\s*)+/i', '', $subject) ?? $subject;
        $subject = strip_subject_list_tags($subject);
    } while ($subject !== $previous);

    return trim(preg_replace('/\s+/', ' ', $subject) ?? $subject);
}


function format_title($s, $charset = 'iso-8859-1')
{
    global $article;
    $s = subject_for_display(recode_header($s, $charset) ?? $s);
    // make this look better on the preview page..
    if (strlen($s) > 150 && !isset($article)) {
        $s = substr($s, 0, 150) . "...";
    } else {
        $s = wordwrap($s, 150);
    }
    return $s;
}

function strip_subject_list_tags($subject): string
{
    $pattern = '/^(?:\s*\[(?:DOC|PEAR|PECL|PHP|ANNOUNCE|GIT-PULLS|STANDARDS|php-standards)(?:-[^\]\r\n]+)?]\s*)+/i';

    return preg_replace($pattern, '', $subject) ?? $subject;
}

function format_date($d, $format = 'Y-m-d H:i:s \U\T\C')
{
    $d = strtotime($d);
    $d = gmdate($format, $d);
    return str_replace(" ", "&nbsp;", $d);
}

/*
 * Translate a group name to the email address for the list. It's almost
 * easy but then we have a bunch of special cases.
 */
function get_list_address($group)
{
    $address = str_replace('.', '-', $group); // php.internals -> php-internals
    $address = str_replace('php-doc-', 'doc-', $address); // php-doc-fr -> doc-fr
    $address = str_replace('php-pear-', 'pear-', $address); // php-pear-dev -> pear-dev
    $address = str_replace('php-pecl-', 'pecl-', $address); // php-pecl-dev -> pecl-dev
    $address = str_replace('php-standards', 'standards-', $address); // php-standards-cvs -> standards-cvs

    $special = [
        'doc-chm' => 'php-doc-chm', # revert earlier removal of php-
        'php-internals' => 'internals',
        'php-internals-win' => 'internals-win',
        'php-doc' => 'phpdoc',
        'php-general-bg' => 'general-bg',
        'php-general-es' => 'general-es',
        'php-git-pulls' => 'git-pulls',
        'php-pres' => 'pres',
        'php-pdo' => 'pdo',
    ];

    if (array_key_exists($address, $special)) {
        $address = $special[$address];
    }

    return $address;
}

function get_subscribe_address($group, $mode = '')
{
    return get_list_address($group) . '+subscribe' . ($mode ? '-' . $mode : '') . '@lists.php.net';
}
