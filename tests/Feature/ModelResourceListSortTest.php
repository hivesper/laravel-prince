<?php

declare(strict_types=1);

namespace Test\Tcds\Io\Prince\Feature;

use PHPUnit\Framework\Attributes\Test;

class ModelResourceListSortTest extends ModelResourceTestCase
{
    private function createInvoices(): void
    {
        TestInvoice::create(['title' => 'Invoice Beta', 'amount' => 150.00]);
        TestInvoice::create(['title' => 'Invoice Alpha', 'amount' => 250.00]);
        TestInvoice::create(['title' => 'Invoice Gamma', 'amount' => 50.00]);
    }

    #[Test]
    public function sorts_ascending_by_default(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'title']));

        $response->assertOk();
        $response->assertJson(['data' => [
            ['title' => 'Invoice Alpha'],
            ['title' => 'Invoice Beta'],
            ['title' => 'Invoice Gamma'],
        ]]);
    }

    #[Test]
    public function sorts_ascending_when_direction_is_explicit(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'amount:asc']));

        $response->assertOk();
        $response->assertJson(['data' => [
            ['amount' => 50.00],
            ['amount' => 150.00],
            ['amount' => 250.00],
        ]]);
    }

    #[Test]
    public function sorts_descending(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'amount:desc']));

        $response->assertOk();
        $response->assertJson(['data' => [
            ['amount' => 250.00],
            ['amount' => 150.00],
            ['amount' => 50.00],
        ]]);
    }

    #[Test]
    public function sorts_by_multiple_columns_in_order(): void
    {
        TestInvoice::create(['title' => 'Invoice Alpha', 'amount' => 100.00]);
        TestInvoice::create(['title' => 'Invoice Beta', 'amount' => 100.00]);
        TestInvoice::create(['title' => 'Invoice Alpha', 'amount' => 200.00]);

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'title:asc,amount:desc']));

        $response->assertOk();
        $response->assertJson(['data' => [
            ['title' => 'Invoice Alpha', 'amount' => 200.00],
            ['title' => 'Invoice Alpha', 'amount' => 100.00],
            ['title' => 'Invoice Beta', 'amount' => 100.00],
        ]]);
    }

    #[Test]
    public function sorts_alongside_a_column_filter(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query([
            'title' => '%Invoice%',
            'sort' => 'amount:desc',
        ]));

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $response->assertJson(['data' => [
            ['amount' => 250.00],
            ['amount' => 150.00],
            ['amount' => 50.00],
        ]]);
    }

    #[Test]
    public function sort_is_case_insensitive_on_the_direction(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'amount:DESC']));

        $response->assertOk();
        $response->assertJson(['data' => [
            ['amount' => 250.00],
            ['amount' => 150.00],
            ['amount' => 50.00],
        ]]);
    }

    #[Test]
    public function empty_sort_is_ignored(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => '']));

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
    }

    #[Test]
    public function unknown_sort_column_is_rejected(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'unknown:asc']));

        $response->assertStatus(400);
    }

    #[Test]
    public function invalid_sort_direction_is_rejected(): void
    {
        $this->createInvoices();

        $response = $this->getJson('/invoices?' . http_build_query(['sort' => 'title:sideways']));

        $response->assertStatus(400);
    }
}
