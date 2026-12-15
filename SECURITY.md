# Security Policy

## Reporting a vulnerability

Report a security vulnerability privately through GitHub. Do not open a public
issue, pull request or discussion for it: a private report is visible only to the
maintainers until a fix and an advisory are published.

1. Sign in to GitHub and open the repository's
   [security page](https://github.com/NielBuys/CodeIgniter/security).
2. Click **Report a vulnerability**, or go straight to
   <https://github.com/NielBuys/CodeIgniter/security/advisories/new>.
3. Fill in the form. Put the details listed below in the description.
4. Submit the report. It becomes a private draft advisory, where the maintainers
   reply and any follow-up takes place.

### What to include

- **Where:** the file and the function or method, for example
  `system/libraries/Upload.php`, `do_upload()`.
- **Versions:** the release of this fork (as shown by
  `composer show nielbuys/framework`, or the downloaded release tag) and the PHP
  version. `CI_VERSION` in `system/core/CodeIgniter.php` matches the release from
  3.1.24 onwards; earlier releases show `3.1.13-dev`.
- **Setup:** the configuration needed to trigger it, such as config items, the
  database driver or the web server.
- **Steps to reproduce:** or a minimal proof of concept. Use made-up data; leave
  out real user data, credentials and host names.
- **Impact:** what an attacker can do, and what they need first (a login, a
  particular setting, or a particular way the application calls the framework).
- **Related reports:** whether upstream CodeIgniter 3 (`bcit-ci/CodeIgniter`) or
  CodeIgniter 4 has the same flaw, and any existing CVE or advisory.
- **Fix:** a suggested fix, if there is one.

### After a report

The maintainers check whether this fork is affected, prepare a fix, and release it
in the next version. The advisory is published with the release. Reporters can be
credited in the advisory.

A vulnerability that is already public, such as a published CVE for CodeIgniter 3,
can be raised in a normal issue so it can be checked against this fork. The ones
already checked are listed under "Known advisories" below.

## About this fork

This repository is a **maintained fork of CodeIgniter 3**, branched from upstream
[`bcit-ci/CodeIgniter`](https://github.com/bcit-ci/CodeIgniter) `3.1-stable`
at version `3.1.13-dev`, with additional PHP 8+ compatibility fixes. Fork releases
continue the numbering from 3.1.13.1; `CI_VERSION` follows the release tag from
3.1.24 onwards.

Upstream CodeIgniter 3 is effectively **end-of-life**: pull requests are no longer
being merged and there is **no official security page or advisory feed**. As a
result, newly discovered CodeIgniter 3 vulnerabilities surface only as third-party
CVEs / advisories, and **they must be patched here manually** — no upstream release
will fix them.

Because this fork diverges from upstream, treat any advisory affecting CodeIgniter 3
`<= 3.1.13` as **"assume potentially affected until verified"**: version-range
matching in CVE databases does not know about this fork, so always confirm against
the actual code in `system/`.

## Tracking new vulnerabilities (no paid tooling required)

There is no official feed, so we aggregate free sources. Recommended passive alerts:

1. **OpenCVE** — <https://app.opencve.io> — create a free account and subscribe to
   vendor `codeigniter`. Emails you when a new CVE is published. Closest equivalent
   to an official security page.
2. **GitHub Advisory Database** —
   <https://github.com/advisories?query=ecosystem%3Acomposer+codeigniter>
   (package `codeigniter/framework`). Has an RSS feed.
3. **`composer audit`** — if installed via Composer, run in CI to check the locked
   version against the PHP security advisories database on every push.
4. **Snyk** — <https://security.snyk.io/package/composer/codeigniter/framework>
5. **Exploit-DB / general web search** — where researcher advisories (e.g. the
   Synacktiv XSS) often appear before a CVE is assigned.
6. **CodeIgniter 4 repository advisories** —
   <https://github.com/codeigniter4/CodeIgniter4/security/advisories>. Much of CI4's
   code comes from CI3, so many CI4 fixes have a CI3 counterpart. New advisories are
   listed here before they reach the global GitHub Advisory Database.

When a source flags something new, verify whether the affected code exists in this
fork's `system/` directory before acting, then patch on a dedicated `tasks/` branch.

## Known advisories and their status in this fork

Based on a systematic sweep (2026-07-17) of the FriendsOfPHP/PHP Security Advisories
DB — the source `composer audit` uses — and the GitHub Advisory Database entries for
`codeigniter/framework`. Re-swept 2026-10-06, 2026-11-14 and 2026-12-15 (see "Sweep log" below).

### Framework issues fixed upstream at or below this fork's base (inherited)

| Advisory | Type | Upstream fix | Fork status |
|---|---|---|---|
| CVE-2014-8684 (GHSA-w9ph-q4h9-rwq6) | Session cookie spoofing / PHP object injection (non-constant-time hash compare) | 3.0.0 | ✅ inherited |
| GHSA-q9j3-4ghj-6h57 / FoP 2015-10-31 | `xss_clean()` XSS-filter bypass | 3.0.3 | ✅ inherited |
| GHSA-27qr-636m-wxg2 / FoP 2016-07-26 | **Critical** SQL injection in ODBC database driver | 3.1.0 | ✅ inherited — query binding present in `odbc_driver.php` |
| `xss_clean()` further hardening | XSS-filter bypass | 3.1.2, 3.1.8 | ✅ inherited |
| Email library `sendmail` RCE | RCE via `-f` argument | 3.1.3 | ✅ inherited — `_validate_email_for_shell()` |
| `set_status_header()` header injection (under Apache) | HTTP header injection | 3.1.4 | ✅ inherited |
| CVE-2018-12071 (GHSA-g434-3q2j-hj4r) | Session fixation (`session.use_strict_mode` mishandled) | 3.1.10 | ✅ inherited — `CI_Session` forces `session.use_strict_mode` and drivers reject unknown IDs via `validateId()` |

### Framework issues never fixed upstream — patched in this fork

| Advisory | Type | Upstream fix | Fork status |
|---|---|---|---|
| Synacktiv error-message XSS (2022-11-29) | Reflected XSS | **None released** | ✅ **Patched here** — `htmlspecialchars` output escaping in `CI_Exceptions::show_error()` / `show_exception()`, per upstream PR [#6113](https://github.com/bcit-ci/CodeIgniter/pull/6113) |
| [GHSA-j389-wxfq-8vwp](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-j389-wxfq-8vwp) | SQL injection (high): bind markers inside backslash-escaped literals replaced on MySQL | **None released** | ✅ **Patched in 3.1.26** — `compile_binds()` finds markers by position, reading the query as MySQL does |
| [GHSA-8g5x-6hj5-xq33](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-8g5x-6hj5-xq33) | Command injection (high): `Image_lib::rotate()` with ImageMagick on PHP 7.4 | **None released** | ✅ **Patched in 3.1.26** — strict angle check |
| [GHSA-r7qc-44vm-4cmf](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-r7qc-44vm-4cmf) | SMTP command injection (medium): line breaks in sender or recipient addresses | **None released** | ✅ **Patched in 3.1.26** — SMTP commands with CR/LF refused |
| [GHSA-hmc4-4cg6-c4w7](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-hmc4-4cg6-c4w7) | XSS (medium): form helpers escaped only the value attribute | **None released** | ✅ **Patched in 3.1.26** — attribute values and option text escaped |
| [GHSA-q8gj-xm37-fxgm](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-q8gj-xm37-fxgm) | XSS (medium): `anchor()`, `anchor_popup()`, `mailto()` URL unescaped | **None released** | ✅ **Patched in 3.1.26** — URL escaped |
| [GHSA-9cfq-mrjh-qr3c](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-9cfq-mrjh-qr3c) | XSS (medium): `img()`, `link_tag()`, `meta()` URLs and values unescaped | **None released** | ✅ **Patched in 3.1.26** — URLs and attribute values escaped |
| [GHSA-3j2j-m43q-5v3m](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-3j2j-m43q-5v3m) | XSS (medium): `auto_link()` script schemes and quotes | **None released** | ✅ **Patched in 3.1.26** — script schemes skipped, `"` escaped in href |
| [GHSA-hp6p-x2rj-34vq](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-hp6p-x2rj-34vq) | Path traversal (medium): `sanitize_filename()` could return `../` or `..\` | **None released** | ✅ **Patched in 3.1.26** — backslashes removed inside the loop |
| [GHSA-gj87-24x7-mgg5](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-gj87-24x7-mgg5) | DoS (medium): very long internationalised domains in e-mail validation | **None released** | ✅ **Patched in 3.1.26** — input over 4096 bytes refused before `idn_to_ascii()` |
| [GHSA-3f4v-pxx2-r43x](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-3f4v-pxx2-r43x) | XSS (low): `show_php_error()` message unescaped | **None released** | ✅ **Patched in 3.1.26** — message escaped, completing the #6113 fix |
| [GHSA-mvmq-mwgf-m969](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-mvmq-mwgf-m969) | Path traversal (low): file cache IDs | **None released** | ✅ **Patched in 3.1.26** — IDs with `..` segments or NUL refused |
| [GHSA-3c67-hqj6-gvx4](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-3c67-hqj6-gvx4) | CSRF token leak (low): `form_open()` matched the base URL anywhere in the action | **None released** | ✅ **Patched in 3.1.26** — CSRF field only when the action starts with the base URL |
| [GHSA-fc3c-4p9p-39vx](https://github.com/NielBuys/CodeIgniter/security/advisories/GHSA-fc3c-4p9p-39vx) | Command injection (low): NetPBM destination folder and fixed temp file | **None released** | ✅ **Patched in 3.1.26** — path escaped, unique temp file |
| X-Forwarded-For leftmost address used behind a trusted proxy (IP spoofing) | IP spoofing | **None released** | ✅ **Opt-in in 3.1.26** — `$config['proxy_ips_rightmost']` reads the header from the right ([#31](https://github.com/NielBuys/CodeIgniter/pull/31)); off by default |

### Reported but NOT applicable to this fork

| Advisory | Why not applicable |
|---|---|
| Query Builder SQLi — CVE-2022-40824, CVE-2022-40827 & siblings (`like()`, `or_where()`, `or_not_like()`, `or_where_in()`, `where()`, `having()`, …) | **Disputed** — only triggers when an app passes raw user input as a column/identifier name; app-misuse, not a framework bug |
| CVE-2024-41344 "CSRF change Administrator password (3.1.13)" | **Application-level** — CI3 ships no admin/user system; this is a flaw in a product built on CI, mis-filed under the framework vendor. Apps must enable `$config['csrf_protection']` |
| CVE-2025-50455 (EasyAppointments `order_by` SQLi) | **Application-level** — an app built on CodeIgniter passes raw user input to `order_by()` as a column name; same class as CVE-2022-40824 above |
| CVE-2022-23556, CVE-2022-39284, CVE-2020-10793, CVE-2025-24013, CVE-2025-54418, CVE-2026-48062, CVE-2026-63220, CVE-2026-63221, CVE-2026-63222, CVE-2026-63223, CVE-2026-130845, CVE-2026-142150 to 142155, CVE-2026-151539, GHSA-pjqh-8mjx-prv5, GHSA-rfhq-c8m5-9pcq, GHSA-844g-vp44-q5q7, GHSA-c588-m3r4-fr4j, GHSA-r6ww-xrh2-fhv4, GHSA-5pj5-5pv5-6237, GHSA-9hf2-g3w9-pfmp, GHSA-jv74-fx4h-m63x, … | **CodeIgniter 4** (`codeigniter4/framework`) — a separate codebase; does not apply to this CI3 fork. See below for the CI3 counterparts |
| CVE-2026-34567, CVE-2026-45138, CVE-2026-45139, CVE-2026-45270 | **CI4MS**, a CMS built on CodeIgniter 4 — application-level and CI4 |
| CVE-2024-31820 (Ecommerce-CodeIgniter-Bootstrap, updated 2026-12-14) | **Application-level** — code execution in that application's own language controller |

> Reminder: version-range matching in CVE databases does not know about this fork.
> Every new `codeigniter/framework` advisory should still be verified against the
> actual `system/` code before assuming it does or does not apply.

### CodeIgniter 4 issues with a CI3 counterpart

| CI4 advisory | CI3 counterpart | Assessment |
|---|---|---|
| CVE-2026-63220 — `IncomingRequest::isSecure()` trusted `X-Forwarded-Proto` / `Front-End-Https` from any client (fixed in 4.7.4 by trusting them only from configured proxies) | `is_https()` in `system/core/Common.php` trusts the same two headers from any client | **Low.** CI3 uses `is_https()` in two places: the scheme of the auto-detected `base_url` (only when `$config['base_url']` is empty, which is not meant for production; the host comes from `SERVER_ADDR`, not the request), and the decision to skip the CSRF cookie when `cookie_secure` is on. A spoofed header changes only the attacker's own response, unless that response is cached and served to others. Restricting the headers to `$config['proxy_ips']`, as CI4 does, would stop HTTPS detection on proxied sites that have not set `proxy_ips`, a breaking change. Not changed; revisit if a CI3-specific report appears. |
| GHSA-fwrw-3m6c-cwjh — bind markers inside escaped literals | `DB_driver::compile_binds()` | **Fixed in 3.1.26** (GHSA-j389-wxfq-8vwp) |
| GHSA-pvrx-9g2r-72cc — CR/LF in SMTP `RCPT TO` | `Email::_send_command()` | **Fixed in 3.1.26** (GHSA-r7qc-44vm-4cmf) |
| GHSA-9j59-qcxw-q7qm — `sanitize_filename()` backslashes | `Security::sanitize_filename()` | **Fixed in 3.1.26** (GHSA-hp6p-x2rj-34vq) |
| GHSA-v2qp-3j3v-5gm5 — `auto_link()` schemes and quotes | `auto_link()` | **Fixed in 3.1.26** (GHSA-3j2j-m43q-5v3m) |
| GHSA-9mvf-vfhw-368r — `idn_to_ascii()` DoS in e-mail validation | `valid_email()` | **Fixed in 3.1.26** (GHSA-gj87-24x7-mgg5) |
| GHSA-q5rv-ww9h-ff7h — leftmost `X-Forwarded-For` address | `Input::ip_address()` | **Opt-in in 3.1.26**: `$config['proxy_ips_rightmost']` (#31); the default is unchanged, because some proxies replace the header instead of appending |
| CVE-2026-142138 (GHSA-ggmm-h89f-fq3v) — form helper attributes unescaped | form helper | **Fixed in 3.1.26** (GHSA-hmc4-4cg6-c4w7) |
| CVE-2026-145677 (GHSA-vrw5-7g84-8r3m) — `anchor()`/`mailto()` URL unescaped | URL helper | **Fixed in 3.1.26** (GHSA-q8gj-xm37-fxgm) |
| CVE-2026-151538 (GHSA-pqh5-g623-pwpj) — `img()`/`script_tag()` `src` unescaped | `img()`, `link_tag()`, `meta()` (CI3 has no `script_tag()`) | **Fixed in 3.1.26** (GHSA-9cfq-mrjh-qr3c) |
| GHSA-xvgh-pg9q-6xg7 — `numeric`/`decimal` rule regex backtracking | `Form_validation::numeric()` has the same overlapping quantifiers; `decimal()` requires the dot and is linear | **Low, not changed.** PCRE's backtrack limit stops the match and the rule fails closed; about 1 ms per call with JIT, 25 ms without |
| GHSA-364h-j8x6-x34x — session forgery through a race in the file handler | `Session_files_driver::read()` / `write()` have a similar new-file window | **Not exploitable as described:** the attack needs a client-chosen unused session ID, which `validateId()` and the forced `session.use_strict_mode` reject. Possible hardening later |

### Differences from upstream kept on purpose

Reviewed and left as they are. A review that compares this fork with CodeIgniter 3
upstream will find these; the reason is recorded here and in the code.

| Area | Difference from upstream | Why it is kept |
|---|---|---|
| `xss_clean()` URL decoding (`system/core/Security.php`, since 3.1.19) | Decodes only `%3C %3E %22 %27 %3D %28 %29 %2F %5C %3B`, once, also when written with spaces (`% 3C`). Upstream decoded the whole string with `rawurldecode()` and also decoded `%`-sequences written with spaces, repeating until the string stopped changing, so double (`%253C`) and split (`%3%43`) encodings were decoded and filtered; here they are returned as they are. | Upstream's decoding altered ordinary text: in `60% acqua`, `% ac` was read as an encoding, giving `60`, byte `0xAC`, `qua`, which is not valid UTF-8. Browsers do not URL-decode HTML text, and decode a URL only once, so the encodings left in place are inert in a page. An application that URL-decodes the cleaned output must run `xss_clean()` again on the decoded value. Covered by `Security_test::test_xss_clean_double_and_split_encodings_are_kept()` and the `60% acqua` check in `Security_test::test_xss_clean()`. |

### Development dependencies

Not shipped to users of this fork (`require-dev` only), but `composer audit` on this
repository can report them.

| Package | Advisory | Status |
|---|---|---|
| `phpunit/phpunit` | CVE-2026-24765 (GHSA-vvj3-c3rp-c85p) — unsafe deserialization in PHPT code-coverage handling; fixed in 9.6.33, 10.5.62 and 11.5.50 | ✅ **Not affected.** `composer.lock` is not committed (it is in `.gitignore`), so CI, `tests/docker` and a fresh `composer install` resolve a fixed version (11.5.58, 10.5.67 and 9.6.39 on 2026-11-14). A local lock created before the fix still reports it; refresh it with `composer update phpunit/phpunit`. Not exploitable in any case: the test suite has no `.phpt` tests, so the affected code path never runs. |

### Sweep log

| Date | Sources | Result |
|---|---|---|
| 2026-07-17 | FriendsOfPHP DB, GitHub Advisory DB | Initial tables above |
| 2026-10-06 | GitHub Advisory DB (`codeigniter/framework`, `nielbuys/framework`, `pocketarc/codeigniter`), FriendsOfPHP DB (no commits under `codeigniter/` since 2026-07-01), Packagist security-advisories API for every package in `composer.lock` (equivalent of `composer audit`), NVD keyword search for CVEs published 2026-07-01 to 2026-10-07, Snyk, web search | No new framework advisory. Added the previously unlisted CVE-2018-12071 (inherited fix) and CVE-2024-41344's ID. New CVEs are CI4 / CI4-app / app-level; one CI4 counterpart (`is_https()`) recorded as low. PHPUnit lock affected but not exploitable. OpenCVE not checked (needs an account); NVD covers the same CVE data. |
| 2026-11-14 | GitHub Advisory DB (`codeigniter/framework`, `nielbuys/framework`, `pocketarc/codeigniter`, and a keyword search for `codeigniter` published after 2026-10-05), Packagist security-advisories API, FriendsOfPHP DB (no commits under `codeigniter/` or `codeigniter4/` since 2026-10-01), `composer audit`, pocketarc releases 3.4.6–3.4.8 (no security fixes), web search | No new framework advisory; the newest CodeIgniter CVEs are the CI4 ones published 2026-08-07, already listed. Older application-level CVEs that name CodeIgniter, published before the previous sweep and not listed above, are recorded here for completeness: Ecommerce-CodeIgniter-Bootstrap CVE-2026-14632 to 14637 (2026-07-04) and CodeIgniter-StudentManagementSystem CVE-2026-9517/9518 (2026-05-26). The NVD API was unavailable (HTTP 503). PHPUnit entry corrected: `composer.lock` is not committed, so fresh installs are not affected. |
| 2026-12-15 | GitHub Advisory DB (`codeigniter/framework`, `nielbuys/framework`, `pocketarc/codeigniter`, `codeigniter4/framework`, keyword search for advisories published or updated after 2026-11-13), the CodeIgniter4 repository's own advisory list, Packagist security-advisories API (the four packages and every locked package), FriendsOfPHP DB (commits under `codeigniter4/` on 2026-11-21, 12-03 and 12-11), NVD keyword search, pocketarc 3.4.9 (PHP 8.7 support, no security fixes), web search | Thirteen fork advisories fixed in 3.1.26 (table above), eight of them counterparts of CodeIgniter 4 advisories, the last being CVE-2026-151538 (`img()`), published on the sweep date. Two more CI4 patterns recorded as low or not exploitable here (`numeric()` regex, file-session race). The other new CI4 CVEs and advisories have no CI3 counterpart or do not affect it. The 2026-11-14 sweep missed CI4 advisories that were listed only in the CodeIgniter4 repository, not yet in the global GitHub database; that list is now a source. `composer audit` not run (Composer not installed on the sweep machine); the Packagist API gives the same data. OpenCVE not checked. |
