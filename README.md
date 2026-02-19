# GYS PRODUCT MENGER

מערכת פייתון מודולרית לניהול מוצרים באתר WordPress + WooCommerce דרך API.

## מה המערכת יודעת לעשות

- ניהול מוצר רגיל ומוצר עם וריאציות.
- יצירת מוצר חדש או עדכון מוצר קיים.
- טעינת כל נתוני המוצר מהאתר (כולל תכונות, תיאור, מחיר, SKU, וריאציות וכו').
- משיכת רשימת התכונות הקיימות באתר לבחירה מתוך התוכנה.
- בניית וריאציות אוטומטית לפי קומבינציות של תכונות (למשל: צבעים × מידות).
- ארכיטקטורה מודולרית עם Plugins (הרחבה ללא שינוי קוד ליבה).
- מצב אינטראקטיבי: הרצת `python main.py` ללא פרמטרים פותחת תפריט עבודה במקום שגיאה.

## מבנה הפרויקט

- `gys_product_manager/config.py` – הגדרות API מקובץ JSON או משתני סביבה.
- `gys_product_manager/api_client.py` – לקוח HTTP עבור WooCommerce REST API.
- `gys_product_manager/services/product_service.py` – פעולות מוצר ולוגיקת יצירת וריאציות.
- `gys_product_manager/plugin_manager.py` – טעינת תוספים מתיקייה נפרדת.
- `gys_product_manager/app.py` – שכבת Orchestration של המערכת.
- `gys_product_manager/cli.py` – ממשק שורת פקודה + מצב אינטראקטיבי.
- `gys_product_manager/interactive.py` – תפריט עבודה למשתמש שמריץ ללא ארגומנטים.
- `gys_product_manager/plugins/` – הרחבות חיצוניות.

## התקנה

```bash
python -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
```

## קובץ הגדרות API

צור קובץ `api_config.json` (קובץ נפרד):

```json
{
  "base_url": "https://your-store.com",
  "consumer_key": "ck_xxx",
  "consumer_secret": "cs_xxx",
  "timeout_seconds": 30
}
```

## שימוש מהיר (ללא פרמטרים)

```bash
python main.py
```

אם קובץ `api_config.json` קיים, ייפתח תפריט אינטראקטיבי לניהול המוצרים.

## שימוש ב-CLI

> ברירת מחדל ל־config: `api_config.json`. ניתן לשנות עם `--config`.

### 1) טעינת מוצר מלא מהאתר

```bash
python main.py get-product 123
python main.py --config my_config.json get-product 123
```

### 2) שליפת תכונות קיימות מהאתר

```bash
python main.py list-attributes
```

### 3) יצירת מוצר חדש או עדכון מוצר קיים

```bash
python main.py save-product --product-json examples/simple_product.json
python main.py save-product --product-json examples/simple_product.json --product-id 123
```

### 4) בניית מוצר עם וריאציות רבות אוטומטית

```bash
python main.py build-variable \
  --product-json examples/variable_product.json \
  --regular-price 299.00 \
  --sku-prefix SHOE
```

המערכת תיצור את המוצר ואת כל הוריאציות לפי קומבינציות התכונות שסומנו כ-`variation: true`.

## מודולריות (Plugins)

כל קובץ Python בתיקייה `gys_product_manager/plugins` שמכיל `register(app)` ייטען אוטומטית.

דוגמה קיימת: `sample_extension.py` שמוסיף פקודת `health`.

```bash
python main.py health
```
