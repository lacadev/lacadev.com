<?php
/**
 * Theme Options.
 *
 * Here, you can register Theme Options using the Carbon Fields library.
 *
 * @link    https://carbonfields.net/docs/containers-theme-options/
 *
 * @package WPEmergeCli
 */

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field\Field;

$optionsPage = Container::make('theme_options', __('Laca Theme', 'laca'))
	->set_page_file('app-theme-options.php')
	->set_page_menu_position(3)
	->add_tab(__('Branding | Thương hiệu', 'laca'), [
		Field::make('html', 'branding_intro', '')
			->set_html('<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0"><p style="margin:0 0 8px;font-weight:600;color:#0369a1">🔧 ' . esc_html__('Thương hiệu', 'laca') . '</p><p style="margin:0;font-size:13px;color:#374151">' . esc_html__('Logo và hình ảnh mặc định dùng chung cho toàn bộ website (cả giao diện sáng và tối).', 'laca') . '</p></div>'),
		Field::make('image', 'logo', __('Logo', 'laca'))
			->set_width(33.33),
		Field::make('image', 'logo_dark', __('Logo Dark', 'laca'))
			->set_width(33.33),
		Field::make('image', 'default_image', __('Default image | Hình ảnh mặc định', 'laca'))
			->set_width(33.33),
		Field::make('radio', 'footer_style', __('Kiểu footer', 'laca'))
			->add_options([
				'editorial' => __('Editorial: gọn, logo + liên hệ (mặc định)', 'laca'),
				'classic'   => __('Cổ điển: nền sáng, 3 cột như bản cũ', 'laca'),
			])
			->set_default_value('editorial'),
	])

	->add_tab(__('Contact | Liên hệ', 'laca'), [
		Field::make('html', 'contact_intro', '')
			->set_html('<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0"><p style="margin:0 0 8px;font-weight:600;color:#0369a1">🔧 Liên hệ</p><p style="margin:0;font-size:13px;color:#374151">Đây là thông tin liên hệ của công ty (địa chỉ, số điện thoại, mạng xã hội...) hiển thị ở footer và các block liên hệ. Chỉnh sửa ở đây sẽ cập nhật trên toàn bộ website.</p></div>'),
		Field::make('html', 'info', __('', 'laca'))
			->set_html('----<i> Information | Thông tin </i>----'),
		Field::make('text', 'company' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'Company | Công ty'),
		Field::make('text', 'address' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'Address | Địa chỉ'),
		Field::make('textarea', 'googlemap' . currentLanguage(), __('', 'laca'))
			->set_attribute('placeholder', 'Google map'),
		Field::make('text', 'email' . currentLanguage(), __('', 'laca'))->set_width(33.33)
			->set_attribute('placeholder', 'Email'),
		Field::make('text', 'phone_number' . currentLanguage(), __('', 'laca'))->set_width(33.33)
			->set_attribute('placeholder', 'Phone number | Số điện thoại'),
		Field::make('text', 'hour_working' . currentLanguage(), __('', 'laca'))->set_width(33.33)
			->set_attribute('placeholder', 'Hour working | Giờ làm việc'),
		Field::make('html', 'socials', __('', 'laca'))
			->set_html('----<i> Socials | Mạng xã hội </i>----'),
		Field::make('text', 'facebook' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'facebook'),
		Field::make('text', 'linkedin' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'linkedin'),
		Field::make('text', 'instagram' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'instagram'),
		Field::make('text', 'tiktok' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'tiktok'),
		Field::make('text', 'youtube' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'youtube'),
		Field::make('text', 'zalo' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'zalo'),
		Field::make('text', 'messenger' . currentLanguage(), __('', 'laca'))->set_width(50)
			->set_attribute('placeholder', 'messenger (https://m.me/...)'),
		Field::make('checkbox', 'floating_contact_enabled', __('Hiển thị cụm nút liên hệ nổi góc dưới phải', 'laca'))
			->set_default_value(true)
			->set_help_text(__('Gom nút gọi điện, Zalo, Messenger, trang Liên hệ cùng nút lên đầu trang và trợ lý AI.', 'laca')),
	])

	->add_tab(__('Archive pages | List bài viết CPT', 'laca'), [
		Field::make('html', 'archive_intro', '')
			->set_html('<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0"><p style="margin:0 0 8px;font-weight:600;color:#0369a1">🔧 Trang danh sách (Archive)</p><p style="margin:0;font-size:13px;color:#374151">Các trường này quy định tiêu đề và mô tả hiển thị trên trang danh sách (archive) của từng loại nội dung, ví dụ trang liệt kê Dịch vụ hoặc Dự án.</p></div>'),
		Field::make('html', 'service', __('', 'laca'))
			->set_html('----<i> Service </i>----'),
		Field::make('text', 'service_page_title' . currentLanguage(), __('', 'laca'))
			->set_attribute('placeholder', 'Service page title | Tiêu đề trang dịch vụ'),
		Field::make('text', 'service_page_description' . currentLanguage(), __('', 'laca'))
			->set_attribute('placeholder', 'Service page description | Mô tả trang dịch vụ'),

		Field::make('html', 'blog_archive_sep', __('', 'laca'))
			->set_html('----<i> Blog </i>----'),
		Field::make('select', 'blog_archive_layout', __('Bố cục trang Blog', 'laca'))
			->set_options([
				'list' => __('Danh sách gọn (ảnh nhỏ)', 'laca'),
				'grid' => __('Lưới thẻ 3 cột', 'laca'),
				'text' => __('Chỉ chữ (không ảnh)', 'laca'),
			])
			->set_default_value('list')
			->set_help_text(__('Áp dụng cho trang Blog ở mọi ngôn ngữ.', 'laca')),
		Field::make('checkbox', 'journey_author_cta_enabled', __('Hiển thị dòng giới thiệu dịch vụ ở cuối bài Hành trình', 'laca'))
			->set_default_value(true)
			->set_help_text(__('Hiển thị 1 dòng ngắn liên kết sang trang Dịch vụ và Giới thiệu ở cuối mỗi bài thuộc Hành trình.', 'laca')),

		Field::make('html', 'project', __('', 'laca'))
			->set_html('----<i> Project </i>----'),
		Field::make('text', 'project_page_title' . currentLanguage(), __('', 'laca'))
			->set_attribute('placeholder', 'Project page title | Tiêu đề trang dự án'),
		Field::make('text', 'project_page_description' . currentLanguage(), __('', 'laca'))
			->set_attribute('placeholder', 'Project page description | Mô tả trang dự án'),
	])

	->add_tab(__('Quà tặng email', 'laca'), [
		Field::make('html', 'lead_magnet_intro', '')
			->set_html('<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0"><p style="margin:0 0 8px;font-weight:600;color:#0369a1">' . esc_html__('Quà tặng khi đăng ký nhận bài', 'laca') . '</p><p style="margin:0;font-size:13px;color:#374151">' . esc_html__('Khai báo các tệp PDF/ZIP làm quà tặng. Sau đó chọn mã quà tặng trong khối Đăng ký nhận tin (Newsletter); hệ thống sẽ tự gửi link tải qua email khi khách đăng ký.', 'laca') . '</p></div>'),
		Field::make('complex', 'laca_lead_magnets', __('Danh sách quà tặng', 'laca'))
			->set_layout('tabbed-vertical')
			->set_collapsed(true)
			->add_fields([
				Field::make('text', 'key', __('Mã quà tặng (key)', 'laca'))
					->set_required(true)
					->set_attribute('pattern', '[a-z0-9-]+')
					->set_help_text(__('Chỉ gồm chữ thường a–z, số 0–9 và dấu gạch ngang (-). Ví dụ: checklist-seo', 'laca')),
				Field::make('text', 'title', __('Tên quà tặng', 'laca'))
					->set_required(true),
				Field::make('file', 'file', __('Tệp quà tặng (PDF / ZIP)', 'laca'))
					->set_type(['application/pdf', 'application/zip'])
					->set_value_type('id')
					->set_required(true),
			])
			->set_header_template('<%- title ? (title + (key ? " (" + key + ")" : "")) : "' . esc_attr__('Quà tặng', 'laca') . '" %>'),
	])

	->add_tab(__('Scripts', 'laca'), [
		Field::make('html', 'scripts_intro', '')
			->set_html('<div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:14px 16px;margin:8px 0"><p style="margin:0 0 8px;font-weight:600;color:#0369a1">🔧 Scripts (Header/Footer)</p><p style="margin:0;font-size:13px;color:#374151">Dùng để chèn các mã theo dõi như Google Analytics, Facebook Pixel... Lưu ý: mã không hợp lệ ở đây có thể làm hỏng toàn bộ website, chỉ nên dán script từ nguồn đáng tin cậy.</p></div>'),
		Field::make('header_scripts', 'crb_header_script', __('Header Script', 'laca')),
		Field::make('footer_scripts', 'crb_footer_script', __('Footer Script', 'laca')),
	]);