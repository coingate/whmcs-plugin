# AGENTS.md

Context for anyone, person or coding agent, changing the CoinGate payment gateway for WHMCS.
`CLAUDE.md` imports this file. How to ship a version: [RELEASING.md](RELEASING.md).

## What it is

A WHMCS payment gateway module. Merchants upload the files in `modules/gateways/` into their own WHMCS install;
WHMCS loads the module from there. There is no auto-update: every merchant updates by hand (see RELEASING.md).

| File | What it does |
|---|---|
| `modules/gateways/coingate.php` | Gateway settings (`coingate_config`) and the "Pay Now" button (`coingate_link`), which creates the CoinGate order |
| `modules/gateways/callback/coingate.php` | The URL CoinGate calls when an order's status changes. Marks the invoice paid, or cancels the WHMCS order |
| `modules/gateways/coingate/client.php` | Loads the CoinGate PHP library and sets the plugin name and version sent to the API |
| `modules/gateways/coingate/whmcs.json`, `logo.png` | The description, version and logo the WHMCS admin shows in Apps & Integrations |
| `modules/gateways/coingate/lib/` | A copy of the CoinGate PHP library (v4.1.0). Change it only by copying a library release |

## How a payment works

1. **Pay Now** (`coingate_link`): creates a CoinGate order with a random 64-character `token`, then records it in
   `mod_coingate_orders` (CoinGate order id, invoice id, token, price, and the invoice balance at that moment).
   The table is created on first use.
2. **Callback**: CoinGate posts the order id, status and token. The callback checks, in this order:
   1. the id is a canonical positive integer (`checkCbTransID` compares strings);
   2. `checkCbTransID`: this order id has not paid an invoice already;
   3. the order is in `mod_coingate_orders`, so this install created it;
   4. the token matches the recorded one (`hash_equals`);
   5. `GET_LOCK` on the token, at most 10 s, so two callbacks for one order can't both credit it; then `checkCbTransID` again;
   6. the order fetched from the CoinGate API matches the recorded invoice, currency and price.

   It then acts on the status from the CoinGate API, never the posted one. `paid` adds a payment of the recorded
   invoice balance (`addInvoicePayment`); `canceled`, `expired` or `invalid` cancels the WHMCS order if the merchant
   chose that in the settings.
3. **Answers.** The plugin's own checks reject with HTTP 400, logged in the Gateway Log as "Rejected", and CoinGate
   retries. A repeat of a callback that already paid the invoice gets HTTP 200 with an empty body: WHMCS's
   `checkCbTransID` ends the request, so CoinGate stops retrying.

Orders created before v2.1.0 have no row in `mod_coingate_orders`, so the callback rejects them; the merchant
marks those invoices paid by hand.

## Settings

Auth Token, Sandbox Mode, Transfer Shopper Billing Details, and what to do with the WHMCS order when the CoinGate
order is canceled, expires or is invalid (no action, or cancel it). A sandbox token works only with Sandbox Mode on.

## Rules for changes

- **Runs on PHP 7.3 to 8.4** (7.3 is the bundled library's minimum). Check every changed file with both:
  `docker run --rm -v "$PWD":/app -w /app php:7.3-cli php -l <file>` and the same with `php:8.4-cli`.
- **Only `modules/gateways/` ships.** Anything else in the repo stays out of the release zip.
- **Single-node MySQL or MariaDB.** `GET_LOCK` is not supported on Galera clusters. Don't add other database-specific SQL.
- **Don't add the token to any other log.** It is stored in `mod_coingate_orders` and appears in the Gateway Log
  (the callback logs the posted fields), both seen only by WHMCS admins. On its own it credits nothing: the callback
  acts on the order fetched from the CoinGate API. The Activity Log gets only the database driver's error, never the
  query bindings.
- **Answer CoinGate within 20 s**, or it drops the callback and retries. The lock waits at most 10 s so a busy answer
  gets back in time; the CoinGate API call still uses the library's 60 s timeout.
- **Every version change** updates `client.php` (`setAppInfo`), `whmcs.json` (`version`), `CHANGELOG.md` and the README, as RELEASING.md lists.

## Testing

There are no automated tests. Test on a real WHMCS install with a CoinGate sandbox account:

- Use a private WHMCS install (a WHMCS development licence must not be publicly reachable), on the newest 8.x
  and 9.x, since their admin screens differ. CoinGate staff can build and remove one with the internal
  `/deploy-whmcs` skill.
- Check at least: a sandbox payment marks the invoice paid once; a second callback for the same order adds nothing;
  a callback with a wrong token, or for an order made elsewhere, is rejected; upgrading over the previous version keeps working.

## Supported versions

Tested on WHMCS 8.13.9 (PHP 8.2) and WHMCS 9.1.3 (PHP 8.4). Activating the gateway differs:
WHMCS 8 under **Setup » Payments » Payment Gateways**, WHMCS 9 under **Configuration » Apps & Integrations**.
