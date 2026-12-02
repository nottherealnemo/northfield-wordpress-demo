"""Pack the Northfield WordPress demo into a WordPress Playground link.

The WordPress site shares its design with the Shopify theme: the stylesheet is wp-base.css plus the
theme's assets/northfield.css and motion.css, and the motion script is the theme's assets/motion.js.
Photos load from the Shopify CDN (cdn-images.json), so the link stays small.
"""
import base64, json, pathlib

here = pathlib.Path(__file__).parent
theme = here / "shared"
banners = here / "banners"
read = lambda path: pathlib.Path(path).read_text(encoding="utf-8")
NF = "/wordpress/wp-content/nf/"
MU = "/wordpress/wp-content/mu-plugins/"

liquid = read(here / "shared" / "product.liquid")
pdp_js = liquid.split("{% javascript %}")[1].split("{% endjavascript %}")[0]

css = "\n\n".join([read(here / "wp-base.css"), read(theme / "northfield.css"), read(theme / "motion.css")])

steps = [
    {"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": "woocommerce"}, "options": {"activate": True}},
    {"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": "advanced-custom-fields"}, "options": {"activate": True}},
    {"step": "mkdir", "path": NF + "pages"},
    {"step": "mkdir", "path": NF + "banners/728x90"},
    {"step": "mkdir", "path": NF + "banners/320x50"},
    {"step": "writeFile", "path": MU + "northfield-demo.php", "data": read(here / "northfield-demo.php")},
    {"step": "writeFile", "path": MU + "northfield-store.css", "data": css},
    {"step": "writeFile", "path": MU + "northfield-motion.js", "data": read(theme / "motion.js")},
    {"step": "writeFile", "path": MU + "northfield-pdp.js", "data": pdp_js},
    {"step": "writeFile", "path": MU + "northfield-cart.js", "data": read(theme / "cart.js")},
    {"step": "writeFile", "path": NF + "cdn-images.json", "data": read(here / "cdn-images.json")},
    {"step": "writeFile", "path": NF + "products.json", "data": read(here / "products.json")},
    {"step": "writeFile", "path": NF + "tasting-notes.json", "data": read(here / "tasting-notes.json")},
    {"step": "writeFile", "path": NF + "page.html", "data": read(here / "page.html")},
    {"step": "writeFile", "path": NF + "header.html", "data": read(here / "header.html")},
    {"step": "writeFile", "path": NF + "footer.html", "data": read(here / "footer.html")},
    {"step": "writeFile", "path": NF + "banners/728x90/index.html", "data": read(banners / "728x90" / "index.html")},
    {"step": "writeFile", "path": NF + "banners/320x50/index.html", "data": read(banners / "320x50" / "index.html")},
]
for page in sorted((here / "pages").glob("*.html")):
    steps.append({"step": "writeFile", "path": NF + "pages/" + page.name, "data": read(page)})
steps.append({"step": "runPHP", "code": read(here / "setup.php")})

blueprint = {
    "$schema": "https://playground.wordpress.net/blueprint-schema.json",
    "landingPage": "/",
    "preferredVersions": {"php": "8.3", "wp": "latest"},
    "features": {"networking": True},
    "login": True,
    "steps": steps,
}

(here / "blueprint.json").write_text(json.dumps(blueprint, indent=2), encoding="utf-8")
url = "https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2Fnottherealnemo%2Fnorthfield-wordpress-demo%2Fmain%2Fblueprint.json"
(here / "playground-link.txt").write_text(url + "\n", encoding="utf-8")
(here / "index.html").write_text(
    '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    '<title>Northfield demo store</title><p>Opening the Northfield demo store. The first load may take a few minutes.</p>'
    f'<p><a id="a" href="{url}">Open the demo store</a></p>'
    '<script>location.replace(document.getElementById("a").href)</script></html>', encoding="utf-8")
print("Built blueprint and client launch link")
