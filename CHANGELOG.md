# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.1] - 2026-12-16

### Changed
- The recovery codes just created are shown in one bordered panel, in two columns, instead of a plain list.

## [1.1.0] - 2026-12-10

### Added
- A guided first second step on **Sign-in & Security**: while the customer has none, a section that gives an
  `alternative_label` argument after the first one is folded under those words (`Block\Security` renders the
  sections one by one; `ViewModel\Security::isFirstSetUp()`).
- A hold on adding a method: while an enrolment admission refuses the customer, the page shows its reason and the
  new container `customer.signin.security.held` in place of the sections (`ViewModel\Security::getSetUpHold()`).

- `Model\RefusalNoticesInterface` (`@api`): the storefront's sentence for each refusal reason, implemented by
  `Model\SignInNotices`.
- The sentence for `RefusalReason::NetworkLimited`: `Too many failed sign-ins came from your network. Try again
  later.`; the visitor stays on the second-step page.

### Changed
- The second-step page tells why a waiting sign-in ended before it sends the visitor to the sign-in page: `Your
  sign-in took too long and has ended. Sign in again.` once the time limit passed, `There were too many wrong
  entries. Sign in again.` once its entries were used up. The recovery-code form sends such a visitor through that
  page, so it says the same. Without any waiting sign-in the page still redirects without a message.
- The page's main block is `Block\Security`.
- Requires `hryvinskyi/magento2-customer-sign-in` and `-api` 1.1.

## [1.0.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-customer-sign-in-checkout`,
  `hryvinskyi/magento2-customer-sign-in-login-as-customer` and `hryvinskyi/magento2-customer-sign-in-privacy-consent`.

## [1.0.0] - 2026-12-02

### Added
- The **Finish signing in** page: after a password that was right, a customer whose account has a second step chooses how to finish signing in, can use one of their recovery codes, or cancels. Once an entry did not work, the page shows how many attempts are left.
- Signing in with the sign-in form or the sign-in pop-up goes on to the **Finish signing in** page when the account has a second step; after the pop-up that page says **Finish signing in with your second step.**
- The **Sign-in & Security** page in My Account, after **Account Information**: the customer's sign-in methods, the number of unused recovery codes, and **Create new recovery codes**. New codes are shown once.
- Removing a sign-in method and creating new recovery codes need a recent sign-in. A customer who signed in too long ago is signed out and asked to sign in again; after signing in they come back to **Sign-in & Security**.
- Other ways to sign in on the sign-in page: under **Sign In** and **Forgot Your Password?**, a rule with **or** on it and the buttons of the sign-in methods, side by side on wide screens and stacked on narrow ones. The section shows once the page's script has run and while at least one method's button shows; Enter in the sign-in form still signs in with the password.
- The places sign-in method modules add their parts to: one on the sign-in page, one on the **Finish signing in** page and one on the **Sign-in & Security** page.
- A signed-in customer who owes the second step the store requires is sent to **Sign-in & Security** from every
  storefront page that asks the customer session to authenticate them (`after` plugin on
  `Magento\Customer\Model\Session::authenticate()`): the platform's My Account pages, any other module's page that asks
  the same, and the catalog and cart actions that ask it. The `customersignin` route and signing out are never held back.
- **Sign-in & Security** shows `Your store requires a second sign-in step for your account. Set one up below to
  continue.` while the customer owes a second step, and the refusal to remove their last second-step method.
- `Model\SecondStepSetUpGateInterface` (`@api`), for a module whose page needs a signed-in customer but does not ask
  the customer session, and the gate's `openRequests` and `exemptions` arguments (`Model\SetUpExemptionInterface`,
  `@api`), filled from a module's `etc/frontend/di.xml`.
- `magento/module-sales` in `require-dev` and `suggest`, for the integration tests.
