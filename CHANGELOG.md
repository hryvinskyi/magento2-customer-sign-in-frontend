# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-18

### Added
- **Two-Step Verification Page** under **Stores** > **Settings** > **Configuration** > **Customers** > **Sign-in Methods**:
  **Help Link Address** (`customer_sign_in/second_step_page/help_url`) and **Help Link Text**
  (`customer_sign_in/second_step_page/help_label`), the link under the recovery code's panel for a customer who has
  no recovery code. Empty shows no link.
- The panel arguments of a block in `customer.signin.verify.methods`: `panel_code`, `sort_order`, `switch_label`,
  `fallback_prompt` and `help_link`. A panel without `sort_order` takes the place 100, after the methods of this
  suite; a panel without `switch_label` is opened by **Use another way to sign in**.
- `Model\SecondStepPanelChoiceInterface` and `Model\SecondStepHelpLinkInterface` (`@api`), and
  `ViewModel\SecondStepHelp`, the store's help link as a layout argument.
- Requires `magento/module-config`.

### Changed
- The second-step page is **Two-step verification**: one card that shows one way to confirm it is the customer at a
  time, with links to the others under it. The page opens on the panel with the lowest `sort_order`;
  `verify/index?method=<code>` opens another one, and the page keeps that choice for the waiting sign-in, also after
  a wrong entry. The page's messages show inside the card.
- The recovery code's panel is the block `customer.signin.verify.recovery`, last in
  `customer.signin.verify.methods` (`sort_order` 1000), with the heading **Sign in with a recovery code** and the button
  **Verify and sign in**. **Cancel** is **Back to sign in**, on the first panel only.
- On a customer's first second step, **Sign-in & Security** shows every method's section side by side as a choice,
  under `Choose one of these ways to confirm it is you when you sign in.`, instead of folding all but the first.

### Removed
- The `alternative_label` argument of a block in `customer.signin.security.sections`, and the fold
  `<details class="customer-signin-alternative">` it made. A method package that gives the argument still works; the
  argument does nothing.
- The phrases `Finish signing in`, `Use a recovery code`, `Cannot use your second step? Enter one of the recovery
  codes you saved. Each code works once.` and `Cancel` from the package's translations.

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
