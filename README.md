# RequestDesk Case Study

This Magento 2 Composer package requires RequestDesk Blog 1.14.7 or later in the 1.x series. The module replaces Qoliber_CaseStudyManager and MagentoAssociation_CaseStudyPublisher together.

## Credits and license

This is a modified version of two earlier modules, combined and changed by RequestDesk from December 2026 on:

- **Qoliber_CaseStudyManager** by Jakub Winkler and [Qoliber](https://qoliber.com). Its composer.json names MIT and its LICENSE file holds the OSL-3.0 text.
- **MagentoAssociation_CaseStudyPublisher** by the Magento Association, OSL-3.0.

The original notices stay in the source files. This package is released under the Open Software License 3.0. See [LICENSE](LICENSE).

## Editorial flow

Members open My Account and use the questionnaire or enter Markdown directly. The worksheet saves separately per customer and study, with one slot for an unsubmitted new study. The transcript is a private reference. The local builder assembles supplied answers or an existing draft, without external generation. Only the detailed description is converted into the Blog body. Review quotes, links, images and publishing permissions before approval.

Admins can assemble temporary notes locally or explicitly send the displayed worksheet to RequestDesk for AI drafting with a separately configured encrypted wizard agent key. The member transcript and private permissions are never automatically included. Only paste approved material into the admin worksheet. Review the result before copying to Content.

In Content > Case Studies > Manage, select the store view and enter an existing Blog post ID or leave it blank to create a private draft. Approve for Blog links the post. A linked post is never rewritten by reapproval. Publish, schedule, edit the byline, set the featured image and assign the Case Studies category in Blog. A member edit returns a submission to review. Unpublishing an existing article is a separate Blog action. Removing a case study does not delete a Blog article.

Members may sign in on a different website from the one that lists case studies. Set Stores > Configuration > General > Case Study Storefront > Member Submissions > Assign New Submissions To so their studies belong to the listing website. Empty keeps the website the form was posted from. A store view that does not exist stops the submission before anything is saved. The Magento Association value is versioned in app/etc/config.php, so the field is read-only in that admin.

A search outage does not block a submission, an approval or a deletion. The failure is written to the log, and admins see a warning. Save the study again once search is available.

## Turning member submissions on or off

Set Stores > Configuration > General > Case Study Storefront > Member Submissions > **Allow Member Submissions**. It is off by default and can differ per website. Off means staff add every case study in Content > Case Studies > Manage, leaving Member empty. From the command line:

    bin/magento config:set casestudy_publisher/submission/enabled 1
    bin/magento cache:flush

## Local rehearsal before release

1. Use a disposable MA copy with outbound notifications captured. Snapshot database, media, store settings, module list, Composer files, redirects and index configuration. Inventory the three REST endpoints and all existing consumers. Do not run an intermediate upgrade with both old and new schemas absent.
2. Package this directory through Composer. The test project must require requestdesk/magento-case-study and requestdesk/magento-blog. Disable the two old modules and enable RequestDesk_CaseStudy in the same release before setup:upgrade. Do not enable old and new routes together. Run setup:upgrade, setup:di:compile, static content deployment and cache clean. Compare role permissions after the ACL namespace change. Check the nginx rule for /case-studies before testing routes.
3. The original entity and store-link tables remain in place. Compare counts, UUIDs, owners, media, active flags and scopes with the snapshot. Run bin/magento requestdesk:case-study:match for a read-only inventory. Review exact slug candidates and manually match changed URLs. Pass --map=STUDY_ID:POST_ID for an existing article or --map=STUDY_ID:draft to prepare a draft. Repeat --map as needed. Preview first. Only --apply writes. Re-run to verify idempotency. Never cut over with unmatched active records or drafts replacing live articles.
4. Verify both desktop and mobile. Test member ownership, saved answers, submission email, admin permissions, store isolation, the Blog publication lifecycle, OpenSearch, API payloads, feed, filters, pagination, canonical URLs and individual legacy redirects. Confirm no membership CTA. Reconcile by store and test every old URL. Get the site owner's acceptance before push or deployment.
5. For rollback, freeze writes and preserve new links, worksheets, posts, submissions and uploads. Restore the paired database, media, module settings, prior code, routing and Composer snapshot in the rehearsal environment. Rebuild indexes and caches. Reconcile intervening changes and verify old links before resuming writes.

## Checks

Run phpunit Test/Unit with a Magento bootstrap that autoloads both extensions. Run node Test/worksheet.cjs. These tests do not replace the local installation and rollback rehearsal.
