# Setup
This guide assumes you've established a Craft site and you're setting up a new store for the first time.

## Create a Snipcart Account
Start by [creating an account](https://app.snipcart.com/register) via Snipcart. Copy your API keys from **Account** → **API Keys** in Snipcart to **Settings** → **Snipcart** on your Craft site.

## Give Staff Access

Staff need Craft’s **Access Snipcart** permission and the **View Snipcart store data** permission to open the plugin’s control-panel section. The view permission includes the store dashboard, orders, customers, abandoned carts, discounts and subscriptions.

Grant the additional permissions only to staff who perform the corresponding operation:

- **Refund Snipcart orders** allows refunds up to the order’s remaining refundable value.
- **Manage Snipcart discounts** allows creating and deleting discounts.
- **Manage Snipcart subscriptions** allows cancelling subscriptions.

Craft administrators retain access to every operation. A staff member with view access can inspect store data without receiving permission to refund orders or change discounts and subscriptions. See [Permissions](docs:feature-tour/permissions) for what each permission allows.

### Orders
Everything here is off by default, but you can configure a number of options that don't require any extra code unless you'd prefer your own markup, field types, and integrations.

Order Comments and gift notes are explained more in [their own section](docs:feature-tour/order-fields), and while email notifications are ready to go you can learn more about using your own templates for them in [Custom Email Notifications](docs:feature-tour/notifications).

### Webhooks
There's nothing to set here, but this part is important: use this URL to [link Snipcart and Craft with webhooks](docs:webhooks/setup).

### Logging
Caching is enabled and somewhat conservative to balance timeliness and speed, and you can adjust that here. Valid webhook requests are always logged. You can change how long they're kept, and turn on logging for custom shipping rates [to help with troubleshooting](docs:troubleshooting/logging).

### Shipping
If you've set up a ShipStation account and want the Snipcart plugin to get live rates or forward orders, this is where you'll need to add your credentials along with a _Ship From_ address.

See the [Shipments page](docs:feature-tour/shipments) for more about how ShipStation integration works.

## Complete a Test Order

Enable [Test Mode](docs:feature-tour/test-mode) and configure the matching test keys. Create a recognisable [product](docs:feature-tour/products), such as a Studio Notebook, with its price and identifier. Follow [Templating](docs:feature-tour/templating) to include the cart assets and render its buy button on the product page.

Open that page as a visitor, add the product and inspect the cart. Check its name, quantity, price and product URL before completing a test checkout. Snipcart needs to be able to reach and validate the product data, so test on a reachable environment when a local URL is unavailable to the service.

After checkout, inspect the order in Snipcart and confirm the corresponding webhook reaches Craft. Check the resulting order and any configured notification or shipping integration. A successful browser checkout does not prove that the webhook was delivered; use [Testing Webhooks](docs:troubleshooting/testing-webhooks) to diagnose that part separately.
