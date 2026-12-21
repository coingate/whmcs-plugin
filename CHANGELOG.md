WHMCS CoinGate Payment Gateway
============================

v2.1.0
----
* Security update, recommended for all merchants: the plugin now accepts payment notifications only for CoinGate orders it created itself, and marks the invoice paid with the amount that was due when the customer clicked Pay Now.
* After updating: payments a customer started before the update are not marked paid automatically, and the "Order Status on …" settings don't cancel those orders. For a few days, check your CoinGate account for paid orders whose WHMCS invoice is still Unpaid, and mark those invoices paid by hand.
* Tested on WHMCS 8.13.9 and 9.1.3.
* Needs the WHMCS database on a single MySQL or MariaDB server, as standard hosting provides. Galera clusters are not supported.
* Adds a database table, `mod_coingate_orders`, the first time a customer clicks Pay Now.
* To update, upload the new files over the old ones. Your settings are kept.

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
