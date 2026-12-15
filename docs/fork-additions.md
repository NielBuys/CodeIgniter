# What this fork adds to CodeIgniter 3

This fork keeps CodeIgniter 3 applications running unchanged. Anything it adds
on top of CodeIgniter 3 is opt-in. This page lists those additions, so you can
find them without reading the changelog. The
[CodeIgniter 3 user guide](https://codeigniter.com/userguide3/) does not
cover them.

## Settings

### `$config['proxy_ips_rightmost']`

*In `application/config/config.php`. Default: `FALSE`. Added in 3.1.26.*

Applies only when `$config['proxy_ips']` lists your reverse proxies.

**What it fixes.** Behind a trusted proxy, `$this->input->ip_address()` takes the
visitor's address from `X-Forwarded-For`. By default it takes the **first**
address in that header. A proxy adds the address it received the request from
to the **end** of the header, after anything the client sent, so the first
address is whatever the client chose:

```
X-Forwarded-For: 198.51.100.7, 203.0.113.9
                 ^ sent by the client  ^ added by your proxy
```

By default `ip_address()` returns `198.51.100.7`, so a client can pretend to
be any address. This fools login throttling, IP bans and allow-lists, logs, and
`sess_match_ip`.

**With the setting on**, the header is read from the right:

- Addresses listed in `proxy_ips` (single addresses or subnets) are skipped,
  and the first other address is returned. Here that is `203.0.113.9`, the
  address your proxy received the request from.
- If every address in the header is one of your proxies, the leftmost one is
  returned.
- A port after an address (`203.0.113.9:5555`, `[2001:db8::9]:5555`) is
  dropped.
- Only the first of `X-Forwarded-For`, `Client-IP`, `X-Client-IP` and
  `X-Cluster-Client-IP` that is present is read. If it holds something that
  is not an address (`unknown`, an empty entry), the request's own address
  (`REMOTE_ADDR`) is returned.

**When to turn it on.** Turn it on when your proxies add to `X-Forwarded-For`,
as most load balancers do, and as nginx does with `$proxy_add_x_forwarded_for`.
List every proxy in the chain in `proxy_ips`:

```php
$config['proxy_ips'] = '10.0.0.0/24';
$config['proxy_ips_rightmost'] = TRUE;
```

It makes no difference for a proxy that replaces the header with a single
address. In either mode, have your proxies remove the forwarding headers they
do not set themselves. Otherwise a client can send one that is passed on
unchanged.
