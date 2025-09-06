# LabMarket Full Build

This repository contains:
- theme_labmarket_extended/ (WordPress theme scaffold)
- plugin_labmarket_extended/ (plugin with importer, filters, shiprocket connector, razorpay helper, sku comparison)
- docs/ (admin & vendor manuals, API docs, sample CSV)
- figma_assets/ (SVG mockups you can import into Figma)

Install on a staging site, then activate WooCommerce and a vendor plugin (Dokan or WCFM) before using the plugin.


## GitHub & Deployment
To push this repo to GitHub, create a new repository and run:

```
git init
git add .
git commit -m "Initial LabMarket full build"
git branch -M main
git remote add origin <your-git-url>
git push -u origin main
```

Ensure you do not push sensitive keys; use environment variables or WordPress options for credentials.
