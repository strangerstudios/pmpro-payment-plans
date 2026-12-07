=== Paid Memberships Pro - Payment Plans ===
Contributors: strangerstudios
Tags: paid memberships pro, pmpro, payment plan, payments
Requires at least: 5.4
Tested up to: 7.1
Stable tag: 0.6.4
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Offer different recurring payment structures on the same level of membership. Users can select a payment plan during the checkout process.

== Description ==

This Add On allows you to offer different recurring payment structures on the same level of membership, such as monthly, quarterly, or annual pricing.

Users can select a payment plan during the checkout process.

== Installation ==

= Prerequisites =
1. You must have Paid Memberships Pro installed and activated on your site.

= Download, Install and Activate! =
1. Download the latest version of the plugin.
1. Unzip the downloaded file to your computer.
1. Upload the /pmpro-approvals/ directory to the /wp-content/plugins/ directory of your site.
1. Activate the plugin through the 'Plugins' menu in WordPress.

= How to Use =
1. Create a membership level and set the pricing on the level to the default or most popular payment you offer. For example, set the main level up as a fixed price per month.
1. Then, locate the “Payment Plans” section and click the “Add Payment Plan” button.
1. Expand the individual payment plan to adjust the name, pricing details, and any additional settings related to expiration or trials.
1. Add additional payment plans if you’d like to offer more than one. The default level pricing will be shown first in the list with any additional active payment plans shown below.
1. Save the membership level and browse to the checkout page for that level to see your plans in action.

View full documentation at: https://www.paidmembershipspro.com/add-ons/pmpro-payment-plans/

== Changelog ==
= 0.6.4 - 2026-12-07 =
* BUG FIX: Fixed the payment plan name and pricing no longer showing on the Membership Account and Billing pages after a renewal. #95 (@dparker1005)
* BUG FIX: Fixed a payment plan's Display Order being overwritten when its settings panel was opened. #96 (@dparker1005)
* BUG FIX: Fixed payment plan IDs changing when plans were reordered or deleted, which could make links and saved data point to the wrong plan. #97 (@dparker1005)
* BUG FIX: Fixed the warning about combining recurring billing with an expiration not showing in payment plan settings. #98 (@dparker1005)
* BUG FIX: Fixed members being able to check out at the level's price when the level pricing option is hidden and a payment plan should be required. #99 (@dparker1005)
* BUG FIX: Payment plan data saved on subscriptions is now removed when the Add On is uninstalled. #100 (@dparker1005)

= 0.6.3 - 2026-11-19 =
* SECURITY: The level confirmation message is no longer included in the payment plan data that is printed on the checkout page for the plan selector script. #94 (@dparker1005)
* BUG FIX: Fixed the level description losing its formatting at checkout when a payment plan is chosen. #93 (@kimcoleman)

= 0.6.2 - 2026-11-18 =
* BUG FIX: Fixed an issue where removing the last payment plan from a level would not save. #92 (@dparker1005)

= 0.6.1 - 2026-09-28 =
* SECURITY: Passwords and other sensitive checkout fields are no longer saved in order meta for PayFast checkouts, and are removed from existing order meta. #91 (@dparker1005)
* SECURITY: Added direct file access protection, unslashed the chosen payment plan ID before sanitizing it, and limited the payment plan admin data to users who can edit levels. #90 (@dparker1005)

= 0.6 - 2026-05-04 =
* ENHANCEMENT: Added a Payment Plan column to the Orders and Subscriptions list tables and the Edit Member panels, plus a Payment Plan section on the single subscription view. The plan is now stored on the subscription record (with self-healing for legacy orders) so reports can group recurring orders by plan. #89 (@kimcoleman)
* ENHANCEMENT: Added a "Learn more" link to the Payment Plans Add On documentation in the level edit settings. #86 (@kimcoleman)
* ENHANCEMENT: Added "Docs" and "Support" links to the plugin row meta on the Plugins screen. #83 (@ipokkel)
* BUG FIX: Fixed a layout jump and stale expiration text when switching payment plans on the checkout page. #88 (@flintfromthebasement)

= 0.5 - 2025-01-10 =
* ENHANCEMENT: Added better support for Group Accounts Add On and Proration Add On. #79 (@MaximilianoRicoTabo)
* ENHANCEMENT: Added logic to allow direct linking to payment plans via query parameter (e.g. `&pmpropp_chosen_plan=2` or `&pmpropp_chosen_plan=L-1-P-4`). #76 (@MaximilianoRicoTabo)
* ENHANCEMENT: Added logic to add Payment Plans information to Site Health. #67 (@MaximilianoRicoTabo)
* BUG FIX: Fixed an issue where discount codes were not being applied correctly for levels with payment plans. #77 (@MaximilianoRicoTabo)
* BUG FIX: Fixed an issue when in some cases the payment plans would save empty values. #80 (@MaximilianoRicoTabo)

= 0.4.1 - 2024-10-24 =
* BUG FIX: Fixed an issue that may have caused payment plans to not be saved correctly. #74 (@dparker1005)

= 0.4 - 2024-09-24 =
* SECURITY: Added extra sanitization to output strings. #71 (@andrewlimaza)
* ENHANCEMENT: Updated the frontend UI for compatibility with PMPro v3.1. #71 (@andrewlimaza, @kimcoleman)
* REFACTOR: Formatting applied to frontend.js #71 (@andrewlimaza)

= 0.3 - 2023-08-24 =
* ENHANCEMENT: General improvements to accessibility for screen readers. (@kimcoleman)
* ENHANCEMENT: Show the payment plan name on the account and billing page instead of just the level's name. (@JarrydLong)
* ENHANCEMENT: Added a filter to allow the payment plan name and cost text to be changed - `pmpropp_plan_cost_text_checkout`. (@andrewlimaza)
* REFACTOR: Refactored code to use default get_option instead of our own wrapper function. (@dwanjuki)
* BUG FIX: Fixed issues where offsite gateways such as PayPal Express, PayFast and other gateways wouldn't show the correct amount charged in the order information. (@JarrydLong)

= 0.2 - 2023-01-03 =
* ENHANCEMENT: Added better UI for inactive plans. (@JarrydLong)
* ENHANCEMENT: Improved support for Addon Packages. (@JarrydLong)
* ENHANCEMENT: Improved logic for determining when to load the javascript on the frontend. (@ipokkel)
* ENHANCEMENT: Improved logic for determining when to run the save payment plan logic in the admin area. (@ipokkel)
* BUG FIX: Fixed an issue in settings where dropdown values would not reflect actual saved settings. (@JarrydLong, @dparker1005)

= 0.1.1 - 2022-03-23 =
* ENHANCEMENT: The selected payment plan will now be remembered at checkout when the page is reloaded. (@JarrydLong)
* ENHANCEMENT: Radio buttons used to select payment plans at checkout now utilize the `pmpro_get_element_class()` function. (@JarrydLong)
* BUG FIX/ENHANCEMENT: Stripe Payment Request button will now show price for selected payment plan. (@JarrydLong)
* BUG FIX: Now checking that a valid payment plan is selected at checkout. (@JarrydLong)
* BUG FIX: Now only clearing payment plan settings when this pluin is deleted and when PMPro is set to delete settings on uninstall. (@JarrydLong)
* REFACTOR: Created new function `pmpropp_get_plan()` to simplify expected behavior of `pmpropp_return_payment_plans()`. (@ideadude)


= 0.1 - 2022-03-17 =
* Initial version.
