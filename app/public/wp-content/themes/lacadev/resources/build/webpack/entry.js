/**
 * The internal dependencies.
 */
const utils = require('../lib/utils');

module.exports = {
  'theme': utils.srcScriptsPath('theme/index.js'),
  'shop': utils.srcStylesPath('theme/shop.scss'),
  'sepay': utils.srcStylesPath('theme/sepay.scss'),
  'sepay-blocks': utils.srcScriptsPath('theme/sepay-blocks.js'),
  'admin': utils.srcScriptsPath('admin/index.js'),
  'login': utils.srcScriptsPath('login/index.js'),
  'editor': utils.srcScriptsPath('editor/index.js'),
  // Laca SEO Admin Bundle
  'laca-seo': [
    utils.srcScriptsPath('admin/laca-seo/index.js'),
    utils.srcStylesPath('admin/laca-seo/index.scss'),
  ],
  // Laca SEO Editor Bundle
  'laca-seo-editor': [
    utils.srcScriptsPath('admin/laca-seo/editor.js'),
    utils.srcStylesPath('admin/laca-seo/editor.scss'),
  ],
  // LUT Grading Admin Bundle
  'lut-grading': [
    utils.srcScriptsPath('admin/lut-grading/index.js'),
    utils.srcStylesPath('admin/lut-grading.scss'),
  ],
};
