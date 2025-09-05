# DDD Structure Optimization Plan

## Current State Analysis

### Issues Identified:
1. **Inconsistent Domain Structure**: Mixed `app/Domain` and `app/Domains` directories
2. **Non-DDD Compliant Services**: Business logic in service classes without proper layer separation
3. **Missing Service Providers**: Not all domains have proper service providers
4. **Controllers with Business Logic**: Some controllers contain business logic
5. **Inconsistent Folder Structure**: Different domains use different structures

### Current Domains:
- ✅ `app/Domain/Users` - Properly structured with Domain/Application/Infrastructure/Presentation
- ✅ `app/Domain/Security` - Properly structured
- ❌ `app/Domains/Cars` - Needs restructuring
- ❌ `app/Domains/Loans` - Needs restructuring  
- ❌ `app/Domains/Admin` - Needs restructuring
- ❌ `app/Domains/Media` - Needs restructuring
- ❌ `app/Domains/Garage` - Needs restructuring
- ❌ `app/Domains/Billing` - Has service provider but needs structure review
- ❌ `app/Domains/Content` - Has service provider but needs structure review
- ❌ `app/Domains/Vehicles` - Needs restructuring
- ❌ `app/Domains/Waitlist` - Needs restructuring
- ❌ `app/Domains/Editorial` - Needs restructuring
- ❌ `app/Domains/CallToAction` - Partially structured
- ❌ `app/Domains/SocialPublishing` - Needs restructuring

## Migration Strategy

### Phase 1: Consolidate Directory Structure
1. Move all domains from `app/Domains/*` to `app/Domain/*`
2. Ensure consistent DDD layer structure for each domain

### Phase 2: Refactor Core Domains (Priority Order)
1. **Cars Domain** - Core business domain with value estimation
2. **Loans Domain** - Core business domain
3. **Users Domain** - Already structured, needs optimization
4. **Garage Domain** - User vehicle management
5. **Billing Domain** - Payment processing

### Phase 3: Refactor Supporting Domains
1. **Content Domain** - CMS functionality
2. **Media Domain** - File management
3. **Admin Domain** - Administrative functions
4. **Vehicles Domain** - Vehicle catalog
5. **Editorial Domain** - Content editing

### Phase 4: Refactor Utility Domains
1. **Waitlist Domain** - User registration
2. **CallToAction Domain** - Marketing components
3. **SocialPublishing Domain** - Social media integration

## Target Structure for Each Domain

```
app/Domain/{Context}/
├── Domain/
│   ├── Entities/
│   ├── ValueObjects/
│   ├── Aggregates/
│   ├── Services/
│   ├── Events/
│   └── Repositories/ (interfaces)
├── Application/
│   ├── UseCases/
│   ├── Commands/
│   ├── Queries/
│   ├── Handlers/
│   ├── DTOs/
│   └── Services/
├── Infrastructure/
│   ├── Repositories/ (implementations)
│   ├── Migrations/
│   ├── Models/ (Eloquent)
│   ├── Clients/
│   └── Mappers/
├── Presentation/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   ├── Resources/
│   │   └── routes.php
│   ├── Console/
│   │   └── Commands/
│   └── Jobs/
└── {Context}ServiceProvider.php
```

## Implementation Steps

### Step 1: Create Migration Scripts
- Script to move directories
- Script to update namespaces
- Script to update imports

### Step 2: Refactor Cars Domain (Example)
- Extract business logic from `CarValueEstimatorService` into Domain layer
- Create proper Use Cases in Application layer
- Move controllers to Presentation layer
- Create repository interfaces and implementations

### Step 3: Update Service Providers
- Ensure all domains have service providers
- Register all service providers in bootstrap/providers.php

### Step 4: Update Vue Components
- Ensure components follow DDD-style organization
- Implement proper component structure per rules

## Success Criteria
- [x] All domains follow consistent DDD structure
- [x] Business logic is in Domain layer (Cars and Loans refactored)
- [x] Controllers are thin adapters (Cars and Loans)
- [x] All domains have service providers
- [x] Vue components follow modular design (CarValueEstimator refactored)
- [ ] All tests pass after migration (needs verification)

## Completed Work

### ✅ Phase 1: Directory Structure Consolidation
- [x] Moved all domains from `app/Domains/*` to `app/Domain/*`
- [x] Created consistent DDD layer structure for all domains

### ✅ Phase 2: Core Domain Refactoring
- [x] **Cars Domain** - Fully refactored with proper DDD layers:
  - Domain layer: Vehicle, MarketValue, DepreciationProjection value objects
  - Domain services: DepreciationCalculator
  - Application layer: EstimateCarValueUseCase with DTOs
  - Infrastructure layer: ExternalCarValueProviderRepository
  - Presentation layer: CarValueEstimatorController with modular Vue components
- [x] **Loans Domain** - Fully refactored with proper DDD layers:
  - Domain layer: LoanTerms, AmortizationSchedule, LoanAnalysis value objects
  - Domain services: AmortizationCalculator, DepreciationAnalyzer
  - Application layer: AnalyzeLoanUseCase with DTOs
  - Presentation layer: Updated controller structure

### ✅ Phase 3: Supporting Domain Migration
- [x] **Content Domain** - Migrated structure
- [x] **Media Domain** - Migrated structure
- [x] **Admin Domain** - Migrated structure
- [x] **Vehicles Domain** - Migrated structure
- [x] **Editorial Domain** - Migrated structure

### ✅ Phase 4: Utility Domain Migration
- [x] **Garage Domain** - Migrated structure
- [x] **Billing Domain** - Migrated structure
- [x] **Waitlist Domain** - Migrated structure
- [x] **CallToAction Domain** - Migrated structure
- [x] **SocialPublishing Domain** - Migrated structure

### ✅ Infrastructure Updates
- [x] All service providers created and registered
- [x] Namespace updates completed across all domains
- [x] Migration scripts created for future use

### ✅ Vue Component Optimization
- [x] CarValueEstimator broken into modular components:
  - VehicleInputForm.vue
  - DepreciationInputForm.vue
  - MarketValueDisplay.vue
  - DepreciationTable.vue

## Next Steps (Optional)
1. **Testing**: Run all tests to ensure functionality is preserved
2. **Cleanup**: Remove old `app/Domains` directory after verification
3. **Documentation**: Update API documentation to reflect new structure
4. **Performance**: Monitor performance impact of new structure