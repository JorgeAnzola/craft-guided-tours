<?php
/**
 * Install Migration
 *
 * Creates the database table for tracking tour completions
 */

namespace jorgeanzola\guidedtours\migrations;

use craft\db\Migration;

class Install extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        // Create the tour completions table
        $this->createTable('{{%guidedtours_completions}}', [
            'id' => $this->primaryKey(),
            'userId' => $this->integer()->notNull(),
            'tourId' => $this->string(100)->notNull(),
            'dateCompleted' => $this->dateTime()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        // Create indexes
        $this->createIndex(
            'idx_guidedtours_user_tour',
            '{{%guidedtours_completions}}',
            ['userId', 'tourId'],
            true
        );

        // Add foreign key to users table
        $this->addForeignKey(
            'fk_guidedtours_user',
            '{{%guidedtours_completions}}',
            'userId',
            '{{%users}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        $this->dropTableIfExists('{{%guidedtours_completions}}');
        return true;
    }
}
