<?php
use Page\Generals as Generals;
use Page\SubscriberviewPage as SubsView;
use Page\User2SubscriberPage as UserPage;

/**
 * Class EditControllerSecurityCest
 *
 * This class contains all methods to test the security fix of the front end
 * edit controller: the posted subscriber id must be bound to the subscriber
 * verified in the controller constructor
 *
 * !!!!Requirements: 3 mailinglists available in frontend at minimum!!!!
 *
 *  * @copyright (C) 2018 Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * @since   4.4.0
 */
class EditControllerSecurityCest
{
	/**
	 * Test method that a guest without editlink and without session subscriber id
	 * cannot save the record of another subscriber by posting a foreign id
	 *
	 * @param   AcceptanceTester         $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	public function GuestSaveWithForeignIdIsRejected(AcceptanceTester $I)
	{
		$I->wantTo("Save as guest with foreign subscriber id");
		$I->expectTo('be rejected and the foreign record stays unchanged');

		Generals::presetComponentOptions($I);

		$table      = Generals::$db_prefix . UserPage::$bwpm_subs_table;
		$victimMail = 'victim-save-' . uniqid() . '@tester-net.nil';
		$victimId   = $this->seedVictim($I, $table, $victimMail);
		$csrfToken  = $this->getCsrfToken($I);

		// Post the edit save task as a real POST with the id of another subscriber
		$this->postEditSave($I, $csrfToken, array(
			'id'          => (string) $victimId,
			'email'       => $victimMail,
			'name'        => 'Hacked',
			'firstname'   => 'Hacked',
			'emailformat' => '0',
			'gender'      => '0',
			'language'    => '',
			'edit'        => 'submit'
		));

		// The request is rejected and redirected to the register view
		$I->waitForElementVisible(SubsView::$view_register, 30);
		$I->seeElement(SubsView::$view_register);

		// The record of the other subscriber is unchanged
		$I->wait(1);
		$I->seeInDatabase($table, array('id' => $victimId, 'email' => $victimMail, 'name' => SubsView::$lastname_fill, 'firstname' => SubsView::$firstname_fill));

		$this->markVictimUsed($I, $table, $victimId, $victimMail);
	}

	/**
	 * Test method that a guest without editlink and without session subscriber id
	 * cannot unsubscribe another subscriber by posting a foreign id with the unsubscribe flag
	 *
	 * @param   AcceptanceTester         $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	public function GuestUnsubscribeWithForeignIdIsRejected(AcceptanceTester $I)
	{
		$I->wantTo("Unsubscribe as guest with foreign subscriber id");
		$I->expectTo('be rejected and the foreign record still exists');

		Generals::presetComponentOptions($I);

		$table      = Generals::$db_prefix . UserPage::$bwpm_subs_table;
		$victimMail = 'victim-unsub-' . uniqid() . '@tester-net.nil';
		$victimId   = $this->seedVictim($I, $table, $victimMail);
		$csrfToken  = $this->getCsrfToken($I);

		// Post the edit save task as a real POST with the unsubscribe flag and the id of another subscriber
		$this->postEditSave($I, $csrfToken, array(
			'id'          => (string) $victimId,
			'email'       => $victimMail,
			'name'        => 'Hacked',
			'firstname'   => 'Hacked',
			'emailformat' => '0',
			'gender'      => '0',
			'language'    => '',
			'edit'        => 'submit',
			'unsubscribe' => '1'
		));

		// The request is rejected and redirected to the register view
		$I->waitForElementVisible(SubsView::$view_register, 30);
		$I->seeElement(SubsView::$view_register);

		// The record of the other subscriber still exists
		$I->wait(1);
		$I->seeInDatabase($table, array('id' => $victimId, 'email' => $victimMail, 'status' => 1));

		$this->markVictimUsed($I, $table, $victimId, $victimMail);
	}

	/**
	 * Test method that a subscriber with a legitimate editlink session cannot save
	 * to the record of another subscriber by replacing the hidden id: the change
	 * is applied to the own record only
	 *
	 * @param   AcceptanceTester         $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	public function LegitSubscriberSaveWithReplacedIdBindsOwnRecord(AcceptanceTester $I)
	{
		$I->wantTo("Save with legitimate editlink session but replaced hidden id");
		$I->expectTo('the change is saved to the own record, the foreign record stays unchanged');

		Generals::presetComponentOptions($I);

		$table = Generals::$db_prefix . UserPage::$bwpm_subs_table;

		// Subscribe and activate the own account
		SubsView::subscribeByComponent($I);
		$I->click(SubsView::$button_register);
		$I->waitForElementVisible(SubsView::$registration_complete, 30);
		$I->see(SubsView::$registration_completed_text, SubsView::$registration_complete);
		SubsView::activate($I, SubsView::$mail_fill_1);

		// Seed the record of another subscriber
		$victimMail = 'victim-bind-' . uniqid() . '@tester-net.nil';
		$victimId   = $this->seedVictim($I, $table, $victimMail);

		$ownId = $I->grabFromDatabase($table, 'id', array('email' => SubsView::$mail_fill_1));

		// Open the edit view with the legitimate editlink
		$editlinkCode = $I->getEditlinkCode(SubsView::$mail_fill_1);
		$I->amOnPage(SubsView::$editlink . $editlinkCode);
		$I->waitForElementVisible(SubsView::$view_edit, 5);

		// Replace the hidden id with the id of the other subscriber
		$I->executeJS("document.querySelector(\"input[name='id']\").value = " . (int) $victimId . ";");

		// Change a value and save
		$options = $I->getManifestOptions('com_bwpostman');

		if ($options->show_firstname_field || $options->firstname_field_obligation)
		{
			$I->fillField(SubsView::$firstname, "Charles");
			$I->scrollTo(SubsView::$button_submit);
			$I->wait(1);
			$I->click(SubsView::$button_submit);
			$I->waitForElementVisible(Generals::$alert_heading, 5);
			$I->see(SubsView::$msg_saved_successfully);

			// The change is applied to the own record
			$I->seeInDatabase($table, array('id' => $ownId, 'firstname' => 'Charles'));
		}
		elseif ($options->show_name_field || $options->name_field_obligation)
		{
			$I->fillField(SubsView::$name, "Crackerbarrel");
			$I->scrollTo(SubsView::$button_submit);
			$I->wait(1);
			$I->click(SubsView::$button_submit);
			$I->waitForElementVisible(Generals::$alert_heading, 5);
			$I->see(SubsView::$msg_saved_successfully);

			// The change is applied to the own record
			$I->seeInDatabase($table, array('id' => $ownId, 'name' => 'Crackerbarrel'));
		}

		// Still in the edit view of the own record
		$I->waitForElementVisible(SubsView::$view_edit, 5);
		$I->seeInField(SubsView::$mail, SubsView::$mail_fill_1);

		// The record of the other subscriber is unchanged
		$I->seeInDatabase($table, array('id' => $victimId, 'email' => $victimMail, 'name' => SubsView::$lastname_fill, 'firstname' => SubsView::$firstname_fill));

		SubsView::unsubscribe($I, SubsView::$button_unsubscribe);
		$this->markVictimUsed($I, $table, $victimId, $victimMail);
	}

	/**
	 * Method to seed the record of another subscriber directly into the database
	 *
	 * The email address is unique per run, so leftover rows from previous runs
	 * without a database rebase cannot break the insert
	 *
	 * @param   AcceptanceTester  $I           tester object
	 * @param   string            $table       subscribers table with prefix
	 * @param   string            $victimMail  unique email address of the victim
	 *
	 * @return  int               id of the seeded subscriber
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	private function seedVictim(AcceptanceTester $I, string $table, string $victimMail): int
	{
		$I->haveInDatabase($table, array(
			'name'        => SubsView::$lastname_fill,
			'firstname'   => SubsView::$firstname_fill,
			'email'       => $victimMail,
			'emailformat' => 1,
			'status'      => 1,
			'editlink'    => 'victimeditlink',
			'activation'  => ''
		));

		return (int) $I->grabFromDatabase($table, 'id', array('email' => $victimMail));
	}

	/**
	 * Method to mark the seeded victim record as used instead of deleting it,
	 * the Db module has no delete action
	 *
	 * @param   AcceptanceTester  $I           tester object
	 * @param   string            $table       subscribers table with prefix
	 * @param   int               $victimId    id of the seeded subscriber
	 * @param   string            $victimMail  unique email address of the victim
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	private function markVictimUsed(AcceptanceTester $I, string $table, int $victimId, string $victimMail)
	{
		$I->updateInDatabase($table, array('email' => 'used-' . $victimMail), array('id' => $victimId));
	}

	/**
	 * Method to get the csrf token name from the public register form
	 *
	 * @param   AcceptanceTester  $I  tester object
	 *
	 * @return  string            name of the csrf token field
	 *
	 * @throws Exception
	 *
	 * @since   4.4.0
	 */
	private function getCsrfToken(AcceptanceTester $I): string
	{
		$I->amOnPage(SubsView::$register_url);
		$I->waitForElementVisible(SubsView::$view_register, 5);

		// The register form holds several hidden inputs (e.g. the security question
		// field "bwp-<number>"); the Joomla csrf token is the one with a 32 char hex name
		return (string) $I->executeJS(
			"var inputs = document.querySelectorAll(\"#bwp_com_form input[type='hidden']\");"
			. "for (var i = 0; i < inputs.length; i++) {"
			. " if (/^[0-9a-f]{32}$/.test(inputs[i].name)) { return inputs[i].name; }"
			. "}"
			. "return '';"
		);
	}

	/**
	 * Method to submit the edit save task as a real POST with a hidden form,
	 * the csrf token is only checked in POST data
	 *
	 * @param   AcceptanceTester  $I          tester object
	 * @param   string            $csrfToken  name of the csrf token field
	 * @param   array             $fields     attack fields
	 *
	 * @return  void
	 *
	 * @since   4.4.0
	 */
	private function postEditSave(AcceptanceTester $I, string $csrfToken, array $fields)
	{
		$fields[$csrfToken] = '1';

		$js = "var f = document.createElement('form');"
			. "f.method = 'POST';"
			. "f.action = '/index.php?option=com_bwpostman&task=edit.save';"
			. "var fields = " . json_encode($fields) . ";"
			. "for (var k in fields) {"
			. " var i = document.createElement('input');"
			. " i.type = 'hidden'; i.name = k; i.value = fields[k];"
			. " f.appendChild(i);"
			. "}"
			. "document.body.appendChild(f);"
			. "f.submit();";

		$I->executeJS($js);
	}
}
