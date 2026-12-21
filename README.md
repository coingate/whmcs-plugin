# WHMCS CoinGate Payment Gateway

Accept cryptocurrency payments on your WHMCS website.

Read the module installation instructions below to get started with CoinGate payment gateway for your shop.

## Requirements

Tested on WHMCS 8.13.9 (PHP 8.2) and WHMCS 9.1.3 (PHP 8.4).
Needs a single-node MySQL or MariaDB database: the callback uses `GET_LOCK`, which Galera clusters don't support.

## Install

Sign up for CoinGate account at <https://coingate.com> for production and <https://sandbox.coingate.com> for testing (sandbox) environment.

Please note, that for "Test" mode you **must** generate separate API credentials on <https://sandbox.coingate.com>. API credentials generated on <https://coingate.com> will **not** work for "Test" mode.

### via FTP

1. Download <https://github.com/coingate/whmcs-plugin/releases/download/v2.1.0/coingate-whmcs-2.1.0.zip>
2. Extract ZIP archive and upload files to web root.
3. Activate the gateway in the admin panel:
   - **WHMCS 8:** go to **Setup » Payments » Payment Gateways**, select **All Payment Gateways** and click **CoinGate**.
   - **WHMCS 9:** go to **Configuration » Apps & Integrations**, search for **CoinGate**, open it and click **Activate**.
4. Inside *CoinGate* block fill the [API Credentials](https://support.coingate.com/en/42/how-can-i-create-coingate-api-credentials) (*Auth Token*) and other fields. Click **Save Changes**. To change these settings later, go to **Payment Gateways** (WHMCS 9: **Configuration » Payment Gateways**, then click the edit icon on the *CoinGate* row).


### Upgrading from v1.* to v2.*
If you're upgrading from version 1.* to 2.*, please read the upgrade guide here: [How to Upgrade CoinGate WHMCS Plugin from Version 1.* to 2.*](https://github.com/coingate/whmcs-plugin/wiki/How-to-Upgrade-CoinGate-WHMCS-Plugin-from-Version-1.*-to-2.*)
