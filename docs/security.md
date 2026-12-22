# Security

What the package does to protect the token and the figures, and what's left to you.

## What you need to do

- **Keep the token in `.env`**, never in `config/perfwatch.php` or your repository.
- **Limit the token in PerfWatch**: only the sites this app shows, and only this server's address under "Allowed addresses". A leaked token is then no use from anywhere else.
- **Make the gates strict.** If clients can sign in, define `viewPerfWatchSite` too, or they'll see each other's sites.
- **Check access yourself** wherever you use the [PHP client](client.md). The gates only cover the pages and components.
- **Protect your cache store.** It holds the figures, but not the token.
- **Keep `APP_DEBUG=false` in production**, as with any Laravel app.

## What the package does

**The token**

- It's sent only from your server, only in a header, and only to the address you set. Redirects aren't followed.
- Plain `http://` is refused unless you allow it, except for `localhost`, `.localhost` and `.test`.
- It's kept out of pages, cache entries, logs, exceptions, `dd()` and `perfwatch:check`. The cache keys contain a one-way hash made from it.

**The pages**

- They're closed to everyone until you define a gate. Emptying `middleware` doesn't open them.
- Hidden and missing sites give the same "404", so nobody can find out which sites exist.
- Livewire components are locked to their site and server, and ask the gates again on every update.
- Pages are marked `no-store`, so shared caches and proxies don't keep them, and `noindex`.
- Everything only reads. The package has no address that changes anything, here or in PerfWatch.

**What's shown**

- All text from PerfWatch is escaped. Page addresses and names can come from visitors' browsers, so treat them as untrusted in your own pages too.
- Links are only made to `http` and `https` addresses.
- Visitors to your app see a general message when something fails. The details go to your log.
- With a content security policy, the styles use the nonce from `Vite::useCspNonce()`. The Blade pages have no scripts.

## If the token leaks

1. In PerfWatch, open **API access** and revoke it.
2. Create a new one, and put it in `.env`.
3. Run `php artisan config:cache` if you cache your config.
4. Run `php artisan cache:clear` if the old figures must go at once. Otherwise they can show for up to 5 minutes.
5. Look at the audit log in PerfWatch for attempts from addresses you don't know.

Anyone who had it could read those sites' figures, but not change anything or read other sites.
