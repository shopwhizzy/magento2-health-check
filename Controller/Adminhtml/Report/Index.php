<?php
/**
 * @copyright ShopWhizzy (https://shopwhizzy.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace ShopWhizzy\HealthCheck\Controller\Adminhtml\Report;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * System > Tools > Store Health Check.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'ShopWhizzy_HealthCheck::report';

    public function __construct(
        Action\Context $context,
        private readonly PageFactory $pageFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Page
    {
        $page = $this->pageFactory->create();
        $page->setActiveMenu('ShopWhizzy_HealthCheck::report');
        $page->getConfig()->getTitle()->prepend(__('Store Health Check'));
        return $page;
    }
}
