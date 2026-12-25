# Setup
Get your webhook endpoint from **Settings** → **Snipcart** → **Webhooks** tab in the plugin settings and add it to the **Webhooks URL** field in [Snipcart's control panel](https://app.snipcart.com/).

That's it! Now Snipcart will post data to your Craft site as stuff happens with the store. Webhooks are automatically [secured and validated](https://docs.snipcart.com/v3/webhooks/introduction#secure-your-webhook-endpoint) using the `X-Snipcart-RequestToken` header that Snipcart sends with each one. When `devMode` is enabled, requests without that header are allowed through, so leave it out when you send your own test requests. A request that includes the header is always validated.

Webhook transactions are logged under _Requests History_ in the Snipcart control panel, so you can confirm success or investigate problems there.