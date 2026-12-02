# Northfield Roasters — WordPress demo

[Open the client demo](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2Fnottherealnemo%2Fnorthfield-wordpress-demo%2Fmain%2Fblueprint.json)

A working WordPress, WooCommerce and Advanced Custom Fields demo running in WordPress Playground. The first load downloads WordPress, plugins and product images and may take a few minutes. Each visitor gets their own browser-based demo; changes and orders are not shared. No real payments are taken.

Includes the storefront, six coffees, product pages, tasting notes, cart, demo checkout, café locations, subscriptions overview and our story.

## Rebuild

Run `python build.py` with Python 3. The required shared styles, scripts and banner files are included. This regenerates `blueprint.json`, `index.html` and `playground-link.txt`.

Images load from the existing public Shopify CDN. WordPress and plugins download from the official WordPress services. GitHub Pages serves the launch page; WordPress itself runs in Playground.
