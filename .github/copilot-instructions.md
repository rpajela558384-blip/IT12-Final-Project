# UI Rules

- Always use Tailwind CSS for styling.
- Never generate invisible UI. Every button, link that acts as a button, and primary action must have high-contrast Tailwind styling with explicit background, text, padding, and rounded classes (for example, `bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700`).
- Do not use plain or unstyled text for primary actions, submit controls, or row actions such as Edit, View, Delete, and Disable.
- Include visible hover and keyboard-focus states on interactive controls.
- Every form must include a visible, clearly styled submit button.
