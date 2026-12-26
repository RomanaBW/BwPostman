<?php
use Page\Generals as Generals;
use Page\SubscriberviewPage as SubsView;

/**
 * Class NewsletterViewSecurityCest
 *
 * This class contains all methods to test the visibility gate of the front
 * end newsletter single view (HtmlView and RawView): only published, sent
 * and access-authorized newsletters may be displayed; the raw preview URL
 * (layout=nl_preview&format=raw, the iframe URL of the public single view)
 * must return an empty body for restricted newsletters
 *
 * !!!!Requirements: the test users of AccessPage::$all_users must be installed
 * (BwPostmanPublisher is used for the logged-in case)!!!!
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
 * @since   4.4.1
 */
class NewsletterViewSecurityCest
{
	/**
	 * Test method that a guest gets no body of an unpublished newsletter on
	 * the raw preview URL
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestRawRequestOfUnpublishedNewsletterHasNoBody(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of an unpublished newsletter as guest");
		$I->expectTo('receive no newsletter body');

		$body = $this->seedNewsletter($I, array('published' => 0));
		$id   = $this->lastSeededId;

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->dontSee($body);
		$I->dontSeeInSource($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a guest gets no body of an unsent newsletter (no
	 * mailing_date) on the raw preview URL
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestRawRequestOfUnsentNewsletterHasNoBody(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of an unsent newsletter as guest");
		$I->expectTo('receive no newsletter body');

		$body = $this->seedNewsletter($I, array('mailing_date' => null));
		$id   = $this->lastSeededId;

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->dontSee($body);
		$I->dontSeeInSource($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a guest gets no body of an access restricted newsletter
	 * on the raw preview URL
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestRawRequestOfRestrictedNewsletterHasNoBody(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of a Special access newsletter as guest");
		$I->expectTo('receive no newsletter body');

		$body = $this->seedNewsletter($I, array('access' => $this->viewLevelId($I, 'Special')));
		$id   = $this->lastSeededId;

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->dontSee($body);
		$I->dontSeeInSource($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a guest receives the body of a published, sent, public
	 * newsletter on the raw preview URL
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestRawRequestOfPublishedSentPublicNewsletterShowsBody(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of a published, sent, public newsletter as guest");
		$I->expectTo('receive the newsletter body');

		$body = $this->seedNewsletter($I, array('access' => $this->viewLevelId($I, 'Public')));
		$id   = $this->lastSeededId;

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->see($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a guest receives the body of a published, sent, public
	 * newsletter via the iframe of the public single view
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestSeesPublishedSentPublicNewsletterViaIframeOnSingleView(AcceptanceTester $I)
	{
		$I->wantTo("open the public single view of a published, sent, public newsletter as guest");
		$I->expectTo('see the iframe with the raw preview URL and the newsletter body inside it');

		$body = $this->seedNewsletter($I, array('access' => $this->viewLevelId($I, 'Public')));
		$id   = $this->lastSeededId;

		$I->amOnPage('/index.php?option=com_bwpostman&view=newsletter&id=' . $id);
		$I->waitForElementVisible("//iframe[@id='myIframe']", 30);
		$I->seeInSource('view=newsletter&amp;layout=nl_preview&amp;format=raw&amp;id=' . $id);

		$I->switchToIFrame("//iframe[@id='myIframe']");
		$I->see($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a published, sent, public archived newsletter stays
	 * viewable for a guest on the raw preview URL (no archive criterion)
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function GuestRawRequestOfArchivedPublishedSentPublicNewsletterShowsBody(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of an archived published, sent, public newsletter as guest");
		$I->expectTo('receive the newsletter body');

		$body = $this->seedNewsletter($I, array(
			'access'       => $this->viewLevelId($I, 'Public'),
			'archive_flag' => 1,
			'archive_date' => '2026-12-20 11:00:00',
		));
		$id   = $this->lastSeededId;

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->see($body);

		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * Test method that a logged-in user whose access level matches sees the
	 * restricted newsletter, while a guest does not (guest case is covered by
	 * GuestRawRequestOfRestrictedNewsletterHasNoBody)
	 *
	 * @param   AcceptanceTester  $I
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	public function UserWithMatchingAccessSeesRestrictedNewsletter(AcceptanceTester $I)
	{
		$I->wantTo("request the raw preview of a Special access newsletter as logged-in user with matching level");
		$I->expectTo('receive the newsletter body');

		$body = $this->seedNewsletter($I, array('access' => $this->viewLevelId($I, 'Special')));
		$id   = $this->lastSeededId;

		// BwPostmanPublisher is member of a group with Special view level
		SubsView::loginToFrontend($I);

		$I->amOnPage($this->rawUrl($id));
		$I->wait(1);

		$I->see($body);

		SubsView::logoutFromFrontend($I);
		$this->markNewsletterUsed($I, $id);
	}

	/**
	 * The raw preview URL, exactly the iframe URL of the public single view
	 *
	 * @param   int  $id  newsletter id
	 *
	 * @return  string
	 *
	 * @since   4.4.1
	 */
	private function rawUrl(int $id): string
	{
		return '/index.php?option=com_bwpostman&view=newsletter&layout=nl_preview&format=raw&id=' . $id;
	}

	/**
	 * The id of the last seeded newsletter
	 *
	 * @var int
	 *
	 * @since   4.4.1
	 */
	private int $lastSeededId = 0;

	/**
	 * Seed a newsletter with a unique secret body directly into the database
	 * and return the body. Fields not given get sane defaults: published=1,
	 * mailing_date set, access Public, not archived.
	 *
	 * @param   AcceptanceTester  $I       tester object
	 * @param   array             $fields  field overrides for the newsletter row
	 *
	 * @return  string            the unique body sentinel
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	private function seedNewsletter(AcceptanceTester $I, array $fields = array()): string
	{
		$nlTable   = Generals::$db_prefix . 'bwpostman_newsletters';
		$bodyTable = Generals::$db_prefix . 'bwpostman_sendmailcontent';

		$subject = 'security-test-' . uniqid();
		$body    = 'BWPM-ACCEPTANCE-SECRET-BODY-' . uniqid();

		$row = array_merge(array(
			'subject'      => $subject,
			'description'  => 'seeded by NewsletterViewSecurityCest',
			'published'    => 1,
			'mailing_date' => '2026-12-20 10:00:00',
			'access'       => $this->viewLevelId($I, 'Public'),
			'archive_flag' => 0,
			'hits'         => 0,
			// NOT NULL columns without default (install.sql), MariaDB strict mode rejects the insert without them
			'intro_text'      => '',
			'intro_text_text' => '',
			'html_version'    => $body,
			'text_version'    => $body,
		), $fields);

		$I->haveInDatabase($nlTable, $row);

		$this->lastSeededId = (int) $I->grabFromDatabase($nlTable, 'id', array('subject' => $subject));

		$I->haveInDatabase($bodyTable, array(
			// id has no auto increment in install.sql, the newsletter id keeps the PK (id, mode) unique per seeded row
			'id'          => $this->lastSeededId,
			'nl_id'       => $this->lastSeededId,
			'mode'        => 1,
			'subject'     => $subject,
			'body'        => $body,
			'from_name'   => 'BwPostman Test',
			'from_email'  => 'tester@ancouver.nil',
			'attachment'  => '',
		));

		return $body;
	}

	/**
	 * Mark the seeded newsletter as used instead of deleting it,
	 * the Db module has no delete action
	 *
	 * @param   AcceptanceTester  $I   tester object
	 * @param   int               $id  id of the seeded newsletter
	 *
	 * @return  void
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	private function markNewsletterUsed(AcceptanceTester $I, int $id): void
	{
		$I->updateInDatabase(Generals::$db_prefix . 'bwpostman_newsletters', array('subject' => 'used-security-test-' . $id), array('id' => $id));
	}

	/**
	 * Get a view level id by its title from the real Joomla installation,
	 * no view level id is hardcoded
	 *
	 * @param   AcceptanceTester  $I     tester object
	 * @param   string            $title view level title (e.g. Public, Special)
	 *
	 * @return  int               the view level id
	 *
	 * @throws Exception
	 *
	 * @since   4.4.1
	 */
	private function viewLevelId(AcceptanceTester $I, string $title): int
	{
		return (int) $I->grabFromDatabase(Generals::$db_prefix . 'viewlevels', 'id', array('title' => $title));
	}
}
