WHMCS CoinGate Payment Gateway
============================

v2.1.0
----
* Callback now accepts only CoinGate orders created by this plugin (verified with a per-order token) and credits only that order's amount.
* Orders created before v2.1.0 are rejected by the callback: check them in CoinGate and mark the invoice paid manually.
* Needs a single-node MySQL or MariaDB database: the callback uses `GET_LOCK`, which Galera clusters don't support.

v2.0.2
----
* Removed deprecated “Receive Currency” setting. Settlement currency is now managed under API App → Currency Settings.
* Added option to pass billing information to the payment processor, improving shopper experience by prefilling details during checkout.

v2.0.1
----
* Directory name fix for CoinGate library

v2.0.0
----
* Plugin was completely refactored
* CoinGate PHP SDK library updated to v4.1.0
* Added possibility to auto-cancel order on canceled, expired or invalid status events
