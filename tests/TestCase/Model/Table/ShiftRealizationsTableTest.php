<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ShiftRealizationsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ShiftRealizationsTable Test Case
 */
class ShiftRealizationsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ShiftRealizationsTable
     */
    protected $ShiftRealizations;

    /**
     * Fixtures
     *
     * @var array
     */
    protected $fixtures = [
        'app.ShiftRealizations',
        'app.Shifts',
        'app.ShiftLines',
        'app.Users',
        'app.ShiftChanges',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('ShiftRealizations') ? [] : ['className' => ShiftRealizationsTable::class];
        $this->ShiftRealizations = $this->getTableLocator()->get('ShiftRealizations', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    public function tearDown(): void
    {
        unset($this->ShiftRealizations);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @uses \App\Model\Table\ShiftRealizationsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @uses \App\Model\Table\ShiftRealizationsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
