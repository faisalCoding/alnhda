<?php

use App\Mcp\Servers\SiteControlServer;
use App\Mcp\Tools\CreateSiteRecordTool;
use App\Mcp\Tools\DeleteSiteRecordTool;
use App\Mcp\Tools\FindSiteRecordsTool;
use App\Mcp\Tools\GetSiteRecordTool;
use App\Mcp\Tools\ListDeletedSiteRecordsTool;
use App\Mcp\Tools\ListSiteDataTool;
use App\Mcp\Tools\RestoreSiteRecordTool;
use App\Mcp\Tools\UpdateSiteRecordTool;
use App\Models\Account;
use App\Models\AdvertisingLicence;
use App\Models\Article;
use App\Models\ImageProperties;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Properties;
use App\Models\SiteRecordDeletion;
use App\Models\Subscription;
use App\Services\SiteData\SiteDataCatalog;

function villaB(): Properties
{
    $project = Project::factory()->create(['name' => 'مشروع النهضة 9']);

    return Properties::factory()->create(['project_id' => $project->id, 'name' => 'فيلا B', 'price' => 1900000]);
}

it('lists the data sets with their editable fields', function () {
    villaB();

    SiteControlServer::tool(ListSiteDataTool::class)
        ->assertOk()
        ->assertSee(['"data":"units"', '"data":"advertising_licences"', '"label":"رخص الإعلان"', '"licence_number"']);
});

it('finds a unit by name and its advertising licence', function () {
    $unit = villaB();
    AdvertisingLicence::factory()->create(['properties_id' => $unit->id, 'licence_number' => '7200555111']);

    SiteControlServer::tool(FindSiteRecordsTool::class, ['data' => 'units', 'search' => 'فيلا B'])
        ->assertOk()
        ->assertSee(['"total":1', '"name":"فيلا B"']);

    SiteControlServer::tool(GetSiteRecordTool::class, ['data' => 'units', 'id' => $unit->id])
        ->assertOk()
        ->assertSee(['"licence_number":"7200555111"', '"name":"مشروع النهضة 9"']);
});

it('filters records by exact field values', function () {
    $unit = villaB();
    AdvertisingLicence::factory()->create(['properties_id' => $unit->id, 'licence_number' => '1111111111']);
    AdvertisingLicence::factory()->create(['licence_number' => '2222222222']);

    SiteControlServer::tool(FindSiteRecordsTool::class, ['data' => 'advertising_licences', 'filters' => json_encode(['properties_id' => $unit->id])])
        ->assertOk()
        ->assertSee('1111111111')
        ->assertDontSee('2222222222');
});

it('refuses filters on unknown or withheld fields', function () {
    SiteControlServer::tool(FindSiteRecordsTool::class, ['data' => 'leads', 'filters' => json_encode(['phone' => '0500000000'])])
        ->assertHasErrors(['Cannot filter on [phone]']);
});

it('updates only editable fields and reports before and after', function () {
    $unit = villaB();

    SiteControlServer::tool(UpdateSiteRecordTool::class, ['data' => 'units', 'id' => $unit->id, 'changes' => json_encode(['price' => 1850000, 'offer' => 1800000])])
        ->assertOk()
        ->assertSee(['"before":', '"after":']);

    expect($unit->refresh())->price->toEqual(1850000)->offer->toEqual(1800000);
});

it('refuses to change fields that are not editable', function () {
    $unit = villaB();

    SiteControlServer::tool(UpdateSiteRecordTool::class, ['data' => 'units', 'id' => $unit->id, 'changes' => json_encode(['id' => 99])])
        ->assertHasErrors(['These fields cannot be changed: id']);
});

it('validates values against the column types', function () {
    $licence = AdvertisingLicence::factory()->create();

    SiteControlServer::tool(UpdateSiteRecordTool::class, ['data' => 'advertising_licences', 'id' => $licence->id, 'changes' => json_encode(['expires_on' => 'not a date'])])
        ->assertHasErrors();

    SiteControlServer::tool(UpdateSiteRecordTool::class, ['data' => 'advertising_licences', 'id' => $licence->id, 'changes' => json_encode(['properties_id' => 9999])])
        ->assertHasErrors();

    expect($licence->refresh()->properties_id)->toBeNull();
});

it('creates an advertising licence for a unit', function () {
    $unit = villaB();

    SiteControlServer::tool(CreateSiteRecordTool::class, [
        'data' => 'advertising_licences',
        'values' => json_encode(['properties_id' => $unit->id, 'licence_number' => '7200999000', 'expires_on' => '2027-05-01']),
    ])->assertOk()->assertSee('7200999000');

    expect(AdvertisingLicence::query()->where('properties_id', $unit->id)->value('licence_number'))->toBe('7200999000');
});

it('keeps read-only data read-only', function () {
    $account = Account::factory()->create();

    SiteControlServer::tool(UpdateSiteRecordTool::class, ['data' => 'accounts', 'id' => $account->id, 'changes' => json_encode(['name' => 'x'])])
        ->assertHasErrors(['accounts is read-only']);
});

it('never shows account passwords, payment details or lead contacts', function () {
    $account = Account::factory()->create(['password' => 'super-secret-pass']);
    Subscription::factory()->create(['account_id' => $account->id, 'payment_account' => 'IBAN-SA-SECRET']);
    Lead::factory()->create(['name' => 'عميل سري', 'phone' => '0555123456']);

    SiteControlServer::tool(GetSiteRecordTool::class, ['data' => 'accounts', 'id' => $account->id])
        ->assertOk()
        ->assertDontSee(['super-secret-pass', 'IBAN-SA-SECRET', '"password"', '"payment_account"']);

    SiteControlServer::tool(FindSiteRecordsTool::class, ['data' => 'leads'])
        ->assertOk()
        ->assertDontSee(['عميل سري', '0555123456']);
});

it('rejects an unknown data set', function () {
    SiteControlServer::tool(FindSiteRecordsTool::class, ['data' => 'admins'])->assertHasErrors();
});

it('only lists data sets whose models and columns exist', function () {
    foreach (SiteDataCatalog::keys() as $key) {
        expect(SiteDataCatalog::readableColumns($key))->toContain('id');

        foreach (SiteDataCatalog::definition($key)['search'] ?? [] as $field) {
            expect(SiteDataCatalog::readableColumns($key))->toContain($field);
        }

        foreach (array_keys(SiteDataCatalog::definition($key)['parents'] ?? []) as $foreignKey) {
            expect(array_keys(SiteDataCatalog::columns($key)))->toContain($foreignKey);
        }
    }
});

it('deletes a unit with its images and licences, and restores all of it', function () {
    $unit = villaB();
    $image = ImageProperties::query()->create(['url' => 'units/b.webp', 'order_by' => 1, 'properties_id' => $unit->id]);
    $licence = AdvertisingLicence::factory()->create(['properties_id' => $unit->id, 'licence_number' => '7201097687']);

    SiteControlServer::tool(DeleteSiteRecordTool::class, ['data' => 'units', 'id' => $unit->id])
        ->assertOk()
        ->assertSee(['"records_removed":3', 'فيلا B']);

    expect(Properties::query()->find($unit->id))->toBeNull()
        ->and(ImageProperties::query()->find($image->id))->toBeNull()
        ->and($licence->refresh()->properties_id)->toBeNull();

    $deletion = SiteRecordDeletion::query()->sole();

    SiteControlServer::tool(ListDeletedSiteRecordsTool::class)->assertOk()->assertSee('"deletion_id":'.$deletion->id);

    SiteControlServer::tool(RestoreSiteRecordTool::class, ['deletion_id' => $deletion->id])
        ->assertOk()
        ->assertSee('"records_restored":3');

    expect(Properties::query()->find($unit->id)?->name)->toBe('فيلا B')
        ->and(ImageProperties::query()->find($image->id))->not->toBeNull()
        ->and($licence->refresh()->properties_id)->toBe($unit->id)
        ->and($deletion->refresh()->restored_at)->not->toBeNull();

    SiteControlServer::tool(RestoreSiteRecordTool::class, ['deletion_id' => $deletion->id])
        ->assertHasErrors(['already restored']);
});

it('will not delete a project that still has units', function () {
    $unit = villaB();

    SiteControlServer::tool(DeleteSiteRecordTool::class, ['data' => 'projects', 'id' => $unit->project_id])
        ->assertHasErrors(['still has units']);

    expect(Project::query()->find($unit->project_id))->not->toBeNull();
});

it('deletes articles and leads but never reveals a lead name in the summary', function () {
    $article = Article::factory()->create(['title' => 'مقال قديم']);
    $lead = Lead::factory()->create(['name' => 'عميل سري', 'phone' => '0555123456']);

    SiteControlServer::tool(DeleteSiteRecordTool::class, ['data' => 'articles', 'id' => $article->id])
        ->assertOk()
        ->assertSee('مقال قديم');

    SiteControlServer::tool(DeleteSiteRecordTool::class, ['data' => 'leads', 'id' => $lead->id])
        ->assertOk()
        ->assertDontSee(['عميل سري', '0555123456']);

    expect(Article::query()->find($article->id))->toBeNull()
        ->and(Lead::query()->find($lead->id))->toBeNull();
});

it('keeps imported market statistics undeletable', function () {
    SiteControlServer::tool(DeleteSiteRecordTool::class, ['data' => 'market_quarters', 'id' => 1])
        ->assertHasErrors(['cannot be deleted']);
});
