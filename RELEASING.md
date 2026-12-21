# Releasing

Merchants install and update this plugin by hand: WHMCS has no auto-update for third-party gateway modules
and does not tell merchants a new version exists. A release is therefore only done when every place merchants
get the plugin from shows it, and, for a security fix, when merchants have been told.

Where merchants get it:

- **GitHub releases**: the zip attached to the release. The README links to it.
- **WHMCS Marketplace**: [listing #2514](https://marketplace.whmcs.com/product/2514-accept-bitcoin-and-cryptocurrency-payments-coingate-for-whmcs),
  published by CoinGate. Shows a version date, a changelog and the WHMCS versions it supports.
- **coingate.com/plugins/whmcs**: links to the CoinGate GitHub organisation.

## 1. Prepare (in the release PR)

1. Set the version in `modules/gateways/coingate/client.php` (`setAppInfo('WHMCS Extension', 'X.Y.Z')`).
   CoinGate sees it in each API call's user agent.
   Set the same version in `modules/gateways/coingate/whmcs.json` (`"version"`), which the WHMCS admin
   shows in the CoinGate app details in Apps & Integrations.
2. Add a `vX.Y.Z` entry at the top of `CHANGELOG.md`, written for merchants: what changes for them,
   and anything they must do after updating.
3. In `README.md`, update the download link to `vX.Y.Z` and the "Tested on" line.
4. Check every changed PHP file on PHP 7.3 and 8.4 (AGENTS.md, "Rules for changes").

## 2. Test

On a private WHMCS test site with a CoinGate sandbox account (`/deploy-whmcs`), on the newest WHMCS 8.x and 9.x:

1. Install the previous release, make a sandbox payment, then update to the new zip over it.
2. Run the checks in AGENTS.md, "Testing", and anything specific to this release.
3. Shut the test site down.

## 3. Publish on GitHub

After the release PR is merged to `master`:

```bash
git switch master && git pull
git tag vX.Y.Z && git push origin vX.Y.Z
git archive --format=zip --output=coingate-whmcs-X.Y.Z.zip vX.Y.Z modules
unzip -Z1 coingate-whmcs-X.Y.Z.zip | grep -v -e '^modules/$' -e '^modules/gateways/'   # must print nothing
gh release create vX.Y.Z coingate-whmcs-X.Y.Z.zip --title vX.Y.Z --notes "<the CHANGELOG entry>"
```

Then download the zip from the release page and check the README link opens it.

## 4. Update the WHMCS Marketplace listing

Sign in to the Marketplace with CoinGate's vendor account and edit listing #2514:

1. the version and its changelog;
2. the supported WHMCS versions (the "Compatibility" tab), matching the "Tested on" line, and the PHP
   requirement (the "Requirements" tab);
3. the download, if the listing serves an uploaded zip rather than linking to GitHub.

Also check that the coingate.com plugin page and CoinGate help centre articles about WHMCS don't name an old
version or old admin paths.

Not yet confirmed (update this section once known): who holds the vendor account, whether the listing serves
its own zip or links to GitHub, and whether WHMCS reviews an update before it goes live.

## 5. Tell merchants

For a release that fixes a security problem, or that merchants must act on, CoinGate tells the merchants whose
orders come from the plugin (CoinGate sees the plugin name in each order's API call). Say what changes, why they
should update, how (the README's install steps, uploading over the old files), and anything they must do afterwards.
For other releases, the changelog is enough.

## Security fixes

Agree with CoinGate's security team, before tagging, how much the changelog and release notes say and when.
Describe what changes for merchants, not how the old version could be attacked, until merchants have had time to update.
