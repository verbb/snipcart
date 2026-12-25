# Order Fields
Snipcart supports custom fields for products and _orders_. Commonly used [order fields](https://docs.snipcart.com/v3/configuration/custom-fields#order-custom-fields) are comments for the store and gift notes, and the Snipcart plugin can send both to ShipStation with a completed order.

Start by adding the fields to your checkout, as described in Snipcart's documentation. The plugin doesn't add them for you. Then go to **Settings → Snipcart → Orders** and enter each field's exact name in **Order Comments Field Name** and **Order Gift Note Field Name**.

When the plugin [sends a completed order to ShipStation](docs:feature-tour/shipments#sending-completed-orders), it uses those names to find what the customer entered. An order with a gift note is also marked as a gift. Both settings are optional, and orders are sent without the note when its setting is empty.
