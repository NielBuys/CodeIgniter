# What this fork adds to CodeIgniter 3

This fork keeps CodeIgniter 3 applications running unchanged. Anything it adds
on top of CodeIgniter 3 is opt-in. This page lists those additions, newest
first in each section, so you can find them without reading the changelog.
The [CodeIgniter 3 user guide](https://codeigniter.com/userguide3/) does not
cover them. Fixes and smaller changes are in the release notes.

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

## Libraries and methods

### Redis sessions over TLS

*Session Library, `redis` driver. Added in 3.1.25.*

For a Redis server that requires TLS, use the `tls://` (or `ssl://`) scheme in
the save path. This needs phpredis 5.0 or later.

```php
$config['sess_driver'] = 'redis';
$config['sess_save_path'] = 'tls://redis.example.com:6380?auth=secret';
```

If the server's certificate is self-signed or issued by a private CA, pass
[SSL context options](https://www.php.net/manual/en/context.ssl.php) as
`stream[...]` parameters. This needs phpredis 5.3 or later.

```php
$config['sess_save_path'] = 'tls://redis.example.com:6380?auth=secret&stream[cafile]=/path/to/ca.pem';
```

Write boolean options as `1` / `0` or `true` / `false`. The `stream[...]`
values are URL-decoded, so encode characters such as `&`, `+` and `%` in them.
`auth` and `prefix` are used as written.

### `is_nullable` in `field_data()`

*Database metadata. Added in 3.1.25.*

Each field returned by `$this->db->field_data('table_name')` has an
`is_nullable` property: `1` if the column accepts NULL, `0` if it is NOT NULL.

It is always present, but not every driver can report it. MySQL (mysqli,
pdo/mysql), PostgreSQL (postgre, pdo/pgsql), SQLite (sqlite3, pdo/sqlite),
Oracle (oci8, pdo/oci) and CUBRID report the real value. SQL Server, Firebird,
DB2 and Informix always return `1`.

### `set_callback_object()`

*Form Validation Library. Added in 3.1.24.*

Sets the object that `callback_` rules are looked up on, instead of the
controller. Use it to run callbacks on a model or another class, without
overwriting `$CI`.

```php
$this->form_validation->set_callback_object($this->user_model);
$this->form_validation->set_rules('email', 'Email', 'callback_email_is_free');
$this->form_validation->run();
```

The library is shared for the whole request, so call it just before `run()`,
not once in a constructor. Pass `NULL` to go back to the controller.

### WebP images

*Image Manipulation Library. Added in 3.1.16.*

The Image Manipulation Library can resize, crop, rotate and watermark WebP
images, and `image/webp` is in the MIME types. Resized and cropped WebP images
keep their transparent areas.
