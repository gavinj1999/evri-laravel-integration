# Evri Pay Cards System Integration

Complete pay cards system for accurate earnings calculations.

## 🚀 Quick Deploy

1. **Copy files to your Laravel project**
2. **Run migrations and seed data**  
3. **Deploy to production**

## 📁 File Structure

```
laravel-integration/
├── database/
│   ├── migrations/
│   │   ├── create_pay_cards_table.php
│   │   └── add_individual_earning_to_parcels_table.php
│   └── seeders/
│       └── PayCardSeeder.php
├── app/
│   ├── Models/
│   │   └── PayCard.php
│   └── Http/Controllers/
│       └── PayCardController.php
├── resources/views/
│   └── admin/
│       └── pay-cards/
│           └── index.blade.php
├── routes/
│   ├── api.php (additions)
│   └── web.php (additions)
└── deploy/
    ├── github-actions-deploy.yml
    └── deploy-script.sh
```

## ⚡ Pay Rates Configured

### Round 596434 (Primary)
- Postable: £0.72 | Small Packet: £0.83 | Packet: £0.90
- Standard: £1.20 | Collections: £0.74

### Round 598208 (Secondary)  
- Postable: £0.56 | Small Packet: £0.64 | Packet: £0.70
- Standard: £0.93 | Collections: £0.74

### Round 593038 (Occasional)
- Postable: £0.56 | Small Packet: £0.65 | Packet: £0.71
- Standard: £0.94 | Heavy: £1.00 | Collections: £0.74

## 🎯 Features

✅ **Accurate earnings calculations** per parcel type  
✅ **Admin interface** to edit pay rates  
✅ **Real-time earnings calculator** for planning  
✅ **Type-specific breakdown** in dashboard  
✅ **Cyberpunk theme** consistent with existing design  

## 📋 Deployment Steps

1. **Copy integration files** to your Laravel project
2. **Run migrations**: `php artisan migrate`
3. **Seed pay cards**: `php artisan db:seed --class=PayCardSeeder`
4. **Push to GitHub**
5. **Auto-deploy triggers** and updates production

## 🔧 Auto-Deployment

Includes GitHub Actions workflow for automatic deployment to your DigitalOcean server when you push to main branch.