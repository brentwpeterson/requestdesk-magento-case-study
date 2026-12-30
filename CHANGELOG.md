# Changelog

## 1.1.0 (unreleased)

- New setting **Allow Member Submissions**, per website and store view, under Stores > Configuration > Case Study Storefront > Member Submissions. **It ships off.** When it is off, the submission form, autosave and My Case Studies addresses return a 404, and the invitation and account link are gone. The directory and the admin keep working.
- Staff can add a case study without choosing a member account.
- The notification address is empty by default. No email is sent until one is set.
- The templates join the Hyva style build on their own, as Blog's do. Run `bin/magento hyva:config:generate` and rebuild the theme CSS after installing, or the directory shows without its spacing.

### Upgrading from 1.0.0

A site that takes member submissions must set these two values in the same release, or its form closes and its notifications stop:

- `casestudy_publisher/submission/enabled` = `1`
- `qoliber_casestudy/settings/marketing_team_email` = the team's address

## 1.0.0

- First release, inside the Magento Association site.
