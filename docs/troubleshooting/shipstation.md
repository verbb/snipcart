# ShipStation
There's a console utility you can use to make sure orders are fed to ShipStation properly.

```shell
./craft snipcart/verify/check-orders
```

Running it will fetch the most recent three Snipcart orders, then query ShipStation for each one to confirm that an order with a matching invoice exists.

```shell
-------------------------------------
Checking last 3 orders...
-------------------------------------
Snipcart SNIP-5556 … ShipStation [✓]
Snipcart SNIP-5557 … ShipStation [✓]
Snipcart SNIP-5558 … ShipStation [✓]
-------------------------------------
Finished in 3.0893619060516 seconds.
```

If an order doesn't exist in ShipStation and was created within the [`reFeedAttemptWindow`](docs:get-started/configuration#refeedattemptwindow) setting (15 minutes by default), the plugin sends it again. To send older missing orders too, pass `1` as the first argument:

```shell
./craft snipcart/verify/check-orders 1
```

Any admin email addresses established in the plugin settings will receive an email summary of the missing ShipStation orders and results of sending them again.